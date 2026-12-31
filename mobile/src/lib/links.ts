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
