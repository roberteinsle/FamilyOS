import { routeForLink } from '@/lib/links';

export function redirectSystemPath({ path, initial }: { path: string; initial: boolean }): string | null {
  const route = routeForLink(path);

  // An unknown link must not throw someone out of the screen they are on.
  return route === '/' && !initial ? null : route;
}
