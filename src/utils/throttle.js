/**
 * Request Animation Frame based throttle
 * Ensures the function runs at most once per animation frame
 */
export function rafThrottle(callback) {
  let rafId = null;
  let lastArgs = null;

  return function throttled(...args) {
    lastArgs = args;

    if (rafId === null) {
      rafId = requestAnimationFrame(() => {
        callback.apply(this, lastArgs);
        rafId = null;
      });
    }
  };
}

/**
 * Standard throttle function
 * Ensures the function runs at most once per specified interval
 */
export function throttle(callback, delay) {
  let lastCall = 0;

  return function throttled(...args) {
    const now = Date.now();
    if (now - lastCall >= delay) {
      lastCall = now;
      callback.apply(this, args);
    }
  };
}

/**
 * Debounce function
 * Delays function execution until after specified time has elapsed without new calls
 */
export function debounce(callback, delay) {
  let timeoutId = null;

  return function debounced(...args) {
    clearTimeout(timeoutId);
    timeoutId = setTimeout(() => {
      callback.apply(this, args);
      timeoutId = null;
    }, delay);
  };
}
