const appDatabase = process.env.MONGO_APP_DATABASE;
const appUsername = process.env.MONGO_APP_USERNAME;
const appPassword = process.env.MONGO_APP_PASSWORD;

if (!appDatabase || !appUsername || !appPassword) {
    throw new Error('MongoDB application user environment is incomplete.');
}

const targetDatabase = db.getSiblingDB(appDatabase);

if (!targetDatabase.getUser(appUsername)) {
    targetDatabase.createUser({
        user: appUsername,
        pwd: appPassword,
        roles: [
            {role: 'readWrite', db: appDatabase},
            {role: 'dbAdmin', db: appDatabase},
        ],
    });
}
