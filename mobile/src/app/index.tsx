import { Redirect } from 'expo-router';

import { useSession } from '@/lib/session';

export default function Index() {
  const { credentials } = useSession();

  return <Redirect href={credentials ? '/recipes' : '/welcome'} />;
}
