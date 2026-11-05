/**
 * First we will load all of this project's JavaScript dependencies.
 */

// Modern ESM import without throwing CommonJS 'require is not defined' in browser
try {
    if (typeof window !== 'undefined') {
        window.appLoaded = true;
    }
} catch (e) {
    console.warn('App script init:', e);
}
