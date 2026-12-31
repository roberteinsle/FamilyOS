import { Redirect } from 'expo-router';

/** E.g. a sign-in link opened while already signed in: just show the start screen. */
export default function NotFound() {
  return <Redirect href="/" />;
}
