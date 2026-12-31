import * as Crypto from 'expo-crypto';

import * as api from './api';
import { pendingSlot } from './storage';

/**
 * The app keeps a random secret and sends only its hash with the request. The
 * link from the mail is worthless without the secret, e.g. for another app.
 */
async function withNewSecret(serverUrl: string, send: (challenge: string) => Promise<unknown>): Promise<void> {
  const bytes = await Crypto.getRandomBytesAsync(32);
  const verifier = Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0')).join('');
  const challenge = await Crypto.digestStringAsync(Crypto.CryptoDigestAlgorithm.SHA256, verifier);

  // Saved first: the mail may be opened after iOS closed the app.
  await pendingSlot.save({ serverUrl, verifier });
  await send(challenge);
}

export const requestLink = (serverUrl: string, email: string) => withNewSecret(serverUrl, (challenge) => api.requestLink(serverUrl, email, challenge));

export const acceptInvitation = (serverUrl: string, token: string) =>
  withNewSecret(serverUrl, (challenge) => api.acceptInvitation(serverUrl, token, challenge));

export type LinkResult = { status: 'signedIn'; credentials: api.Credentials } | { status: 'invalid' } | { status: 'needsAge'; serverUrl: string };

export async function openLink(token: string, deviceName: string, ageConfirmed: boolean): Promise<LinkResult> {
  const pending = await pendingSlot.load();
  if (pending === null) {
    return { status: 'invalid' };
  }

  try {
    const apiToken = await api.exchangeLink(pending.serverUrl, token, pending.verifier, deviceName, ageConfirmed);
    await pendingSlot.clear();

    return { status: 'signedIn', credentials: { serverUrl: pending.serverUrl, token: apiToken } };
  } catch (error) {
    if (error instanceof api.ApiError && error.status === 410) {
      return { status: 'invalid' };
    }
    if (error instanceof api.ApiError && error.status === 422 && error.fields.age_confirmed) {
      return { status: 'needsAge', serverUrl: pending.serverUrl };
    }
    throw error;
  }
}
