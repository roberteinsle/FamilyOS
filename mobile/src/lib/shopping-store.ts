import { ApiError, type Credentials, fetchShopping, sendShopping } from './api';
import { apply, type Change, type Entry, inverse, isOpen, type Overview } from './shopping';

const RETRY_FIRST = 5_000;
const RETRY_MAX = 60_000;
/** After the last change the server is asked once: shelf of new products, changes of others. */
const SETTLE = 1_500;
const MAX_UNDO = 20;

export type Saved = { owner: string; overview: Overview; queue: Entry[] };

/** Where the list waits while there is no signal. */
export type Disk = { load: () => Saved | null; save: (saved: Saved) => void };

export type ShoppingState = {
  /** null until the list was loaded once. */
  overview: Overview | null;
  /** Changes the server does not have yet. */
  pending: number;
  connection: 'ok' | 'offline' | 'waiting';
  /** Why there is no list at all. */
  error: unknown;
  /** What the undo button takes back. */
  undo: string | null;
  /** The trip just finished, until the next change. */
  finished: boolean;
  /** Added by typing, the latest first. */
  recent: string[];
};

const OFFLINE = 0;
const mustWait = (status: number) => [OFFLINE, 408, 425, 429].includes(status) || status >= 500;

/**
 * The list on this iPhone. Every tap shows at once and waits in a queue until the server has it,
 * also across a restart of the app. What is shown is the server's last state plus the queue.
 */
export class ShoppingStore {
  private base: Overview | null = null;
  private queue: Entry[] = [];
  private undoStack: { label: string; entries: Entry[] }[] = [];
  private changes = 0;
  private draining = false;
  private stopped = true;
  private retryDelay = RETRY_FIRST;
  private retryTimer: ReturnType<typeof setTimeout> | undefined;
  private settleTimer: ReturnType<typeof setTimeout> | undefined;
  private listeners = new Set<() => void>();
  private state: ShoppingState = { overview: null, pending: 0, connection: 'ok', error: null, undo: null, finished: false, recent: [] };
  /** The first part of a Sanctum token is its number and no secret. */
  private readonly owner: string;

  constructor(
    private readonly credentials: Credentials,
    private readonly disk: Disk,
    private readonly on: { signedOut: () => void; refused: (error: ApiError) => void },
  ) {
    this.owner = `${credentials.serverUrl}#${credentials.token.split('|')[0]}`;
    const saved = disk.load();
    if (saved?.owner === this.owner) {
      this.base = saved.overview;
      this.queue = saved.queue;
      this.publish();
    }
  }

  readonly getState = () => this.state;

  readonly subscribe = (listener: () => void) => {
    this.listeners.add(listener);

    return () => void this.listeners.delete(listener);
  };

  start() {
    this.stopped = false;
    void this.drain();
  }

  stop() {
    this.stopped = true;
    clearTimeout(this.retryTimer);
    clearTimeout(this.settleTimer);
  }

  /** Changes products; `label` names them on the undo button. */
  commit(changes: Change[], label: string, { typed = false } = {}) {
    const { overview } = this.state;
    if (overview === null || changes.length === 0) {
      return;
    }
    this.undoStack.push({ label, entries: inverse(overview.products, changes).map((change) => ({ kind: 'change', change })) });
    const recent = typed ? [changes[0].name, ...this.state.recent.filter((name) => name !== changes[0].name)] : this.state.recent;
    this.add(changes.map((change) => ({ kind: 'change', change })), { recent, finished: false });
  }

  /** What is in the trolley becomes bought. */
  finish(id: string, label: string) {
    const products = this.state.overview?.products ?? [];
    const got = products.filter((product) => product.got);
    if (got.length === 0) {
      return;
    }
    this.undoStack.push({ label, entries: [{ kind: 'undo', id, changes: inverse(products, got.map(({ name }) => ({ name }))) }] });
    this.add([{ kind: 'finish', id }], { recent: [], finished: true });
  }

  undo() {
    this.add(this.undoStack.pop()?.entries ?? [], { finished: false });
  }

  /** Takes over the server's state, unless somebody changed something in the meantime. */
  readonly refresh = async (): Promise<void> => {
    if (this.queue.length > 0) {
      return this.drain();
    }
    const before = this.changes;
    try {
      const overview = await fetchShopping(this.credentials);
      if (this.stopped || before !== this.changes) {
        return;
      }
      this.base = overview;
      this.save();
      this.publish({ connection: 'ok', error: null });
    } catch (error) {
      // No longer in the family, or the server has no list: nothing old stays on the screen.
      if (error instanceof ApiError && error.status === 404) {
        this.base = null;
      }
      this.failed(error);
    }
  };

  private add(entries: Entry[], state: Partial<ShoppingState>) {
    if (entries.length === 0) {
      return;
    }
    this.undoStack = this.undoStack.slice(-MAX_UNDO);
    this.changes++;
    this.queue = [...this.queue, ...entries];
    this.save();
    this.publish(state);
    void this.drain();
  }

  private async drain() {
    if (this.draining || this.stopped) {
      return;
    }
    this.draining = true;
    clearTimeout(this.retryTimer);
    clearTimeout(this.settleTimer);
    try {
      while (this.queue.length > 0 && !this.stopped) {
        const [entry] = this.queue;
        let accepted = true;
        try {
          await sendShopping(this.credentials, entry);
        } catch (error) {
          if (!(error instanceof ApiError) || error.status === 401 || mustWait(error.status)) {
            this.failed(error);
            return;
          }
          // Refused for good: without it the list shows what the server has.
          accepted = false;
          this.on.refused(error);
        }
        if (this.stopped) {
          return;
        }
        this.base = accepted && this.base !== null ? apply(this.base, entry) : this.base;
        this.queue = this.queue.slice(1);
        this.retryDelay = RETRY_FIRST;
        this.save();
        this.publish({ connection: 'ok' });
      }
    } finally {
      this.draining = false;
    }
    if (!this.stopped) {
      this.settleTimer = setTimeout(() => void this.refresh(), SETTLE);
    }
  }

  private failed(error: unknown) {
    if (this.stopped) {
      return;
    }
    const status = error instanceof ApiError ? error.status : -1;
    if (status === 401) {
      this.on.signedOut();
      return;
    }
    this.publish({ connection: status === OFFLINE ? 'offline' : 'waiting', error });
    if (this.queue.length > 0) {
      clearTimeout(this.retryTimer);
      this.retryTimer = setTimeout(() => void this.drain(), this.retryDelay);
      this.retryDelay = Math.min(this.retryDelay * 2, RETRY_MAX);
    }
  }

  private save() {
    if (this.base !== null) {
      this.disk.save({ owner: this.owner, overview: this.base, queue: this.queue });
    }
  }

  private publish(state: Partial<ShoppingState> = {}) {
    this.state = {
      ...this.state,
      ...state,
      overview: this.base === null ? null : this.queue.reduce(apply, this.base),
      pending: this.queue.length,
      undo: this.undoStack.at(-1)?.label ?? null,
    };
    this.listeners.forEach((listener) => listener());
  }
}

export const openCount = (overview: Overview | null) => overview?.products.filter(isOpen).length ?? 0;
