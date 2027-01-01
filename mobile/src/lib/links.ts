/** Links that open the app, and the address of the server. */

const TOKEN = '([a-f0-9]{64})';

/**
 * Turns an incoming link into a screen: https://server/app/login/{token},
 * familyos://login/{token} and https://server/invite/{token}. Everything else opens the start screen.
 */
export function routeForLink(link: string): string {
  const path = link.replace(/^[a-z][a-z0-9+.-]*:\/\//i, '/').replace(/[?#].*$/, '');
  const login = path.match(new RegExp(`/login/${TOKEN}$`));
  const invite = path.match(new RegExp(`/invite/${TOKEN}$`));

  return login ? `/login/${login[1]}` : invite ? `/invite/${invite[1]}` : '/';
}

/** The draft a notification is about; its data comes from outside, so only the exact form counts. */
export function importFromNotification(url: unknown): string | null {
  return (typeof url === 'string' && url.match(/^\/recipes\/import\/([0-9a-f]{8}(?:-[0-9a-f]{4}){3}-[0-9a-f]{12})$/)?.[1]) || null;
}

/** A page of the own server, for what the app does not show itself. */
export function webPageFromNotification(serverUrl: string, url: unknown): string | null {
  return typeof url === 'string' && /^\/[a-z0-9/-]*$/i.test(url) && !url.startsWith('//') ? `${serverUrl}${url}` : null;
}

/** "Example.com/" becomes "https://example.com"; null for anything that is not an https address. */
export function normalizeServerUrl(input: string): string | null {
  const text = input.trim().replace(/\s+/g, '');
  const match = text.match(/^(?:https:\/\/)?([a-z0-9-]+(?:\.[a-z0-9-]+)+(?::\d{1,5})?)(?:\/.*)?$/i);

  return match ? `https://${match[1].toLowerCase()}` : null;
}

export function normalizeEmail(input: string): string | null {
  const email = input.trim().toLowerCase();

  return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email) ? email : null;
}
