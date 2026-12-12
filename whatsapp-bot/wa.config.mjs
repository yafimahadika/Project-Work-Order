import path from 'node:path';

export default {
  apiKey: process.env.WA_API_KEY,
  sessionId: process.env.WA_SESSION_ID || 'myrepublic-complaint-local',
  host: '127.0.0.1',
  port: 8080,
  headless: true,
  qrTimeout: 0,
  authTimeout: 180,
  userDataDir: path.resolve('.session', 'browser'),
  sessionDataPath: path.resolve('.session'),
};
