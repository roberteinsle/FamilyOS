import Constants from 'expo-constants';

/** Server the app talks to unless someone enters their own; set at build time (app.config.ts). */
export const defaultServerUrl = String(Constants.expoConfig?.extra?.serverUrl);

/** Keychain group the share extension reads the sign-in from (plugins/with-share-extension.js). */
export const sharedGroup = String(Constants.expoConfig?.extra?.sharedGroup);
