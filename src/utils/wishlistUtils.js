/**
 * Wishlist Utilities - Helper functions for localStorage operations
 * These utilities manage guest wishlists stored in browser localStorage
 */

// localStorage key for wishlists
const WISHLIST_STORAGE_KEY = "bhr_wishlists";

/**
 * Get all wishlists from localStorage
 * @returns {Array} Array of wishlist objects
 */
export function getLocalWishlists() {
  try {
    const stored = localStorage.getItem(WISHLIST_STORAGE_KEY);
    return stored ? JSON.parse(stored) : [];
  } catch (err) {
    console.error("Error reading wishlists from localStorage:", err);
    return [];
  }
}

/**
 * Set wishlists in localStorage
 * @param {Array} wishlists - Array of wishlist objects to save
 */
export function setLocalWishlists(wishlists) {
  try {
    localStorage.setItem(WISHLIST_STORAGE_KEY, JSON.stringify(wishlists));
  } catch (err) {
    console.error("Error saving wishlists to localStorage:", err);
  }
}

/**
 * Clear wishlists from localStorage
 * Used when user logs in and syncs with database
 */
export function clearLocalWishlists() {
  try {
    localStorage.removeItem(WISHLIST_STORAGE_KEY);
  } catch (err) {
    console.error("Error clearing wishlists from localStorage:", err);
  }
}

/**
 * Get or create default wishlist
 * Ensures user always has "My Wishlist" as default
 * @param {Array} wishlists - Current wishlists
 * @param {Boolean} isLocalStorage - Whether this is for localStorage (needs local IDs)
 * @returns {Object} Default wishlist
 */
export function getOrCreateDefaultWishlist(wishlists, isLocalStorage = false) {
  let defaultList = wishlists.find((list) => list.list_name === "My Wishlist");

  if (!defaultList) {
    defaultList = {
      id: isLocalStorage ? `local_${Date.now()}` : undefined,
      list_name: "My Wishlist",
      properties: [],
      created_at: new Date().toISOString(),
    };
    wishlists.push(defaultList);
  }

  return defaultList;
}

/**
 * Check if property exists in a wishlist
 * @param {Object} wishlist - Wishlist object
 * @param {Number} propertyId - Property ID to check
 * @returns {Boolean} True if property is in wishlist
 */
export function isPropertyInWishlist(wishlist, propertyId) {
  if (!wishlist.properties) return false;
  return wishlist.properties.some((prop) => {
    // Handle both direct IDs and object format
    const propId =
      typeof prop === "object" ? prop.id || prop.property_id : prop;
    return Number(propId) === Number(propertyId);
  });
}

/**
 * Get total property count across all wishlists
 * @param {Array} wishlists - Array of wishlists
 * @returns {Number} Total count of all saved properties
 */
export function getTotalPropertyCount(wishlists) {
  return wishlists.reduce(
    (sum, list) => sum + (list.properties?.length || 0),
    0,
  );
}

/**
 * Get count of properties saved in a specific wishlist
 * @param {Object} wishlist - Wishlist object
 * @returns {Number} Property count
 */
export function getWishlistPropertyCount(wishlist) {
  return wishlist.properties?.length || 0;
}

/**
 * Format wishlists for API sync
 * Removes UI-specific fields and formats for backend
 * @param {Array} wishlists - Wishlist objects to format
 * @returns {Array} Formatted wishlists for sync
 */
export function formatWishlistsForSync(wishlists) {
  return wishlists
    .filter((list) => list.list_name !== undefined)
    .map((list) => ({
      list_name: list.list_name,
      properties: Array.isArray(list.properties)
        ? list.properties.map((prop) =>
            typeof prop === "object" ? prop.id || prop.property_id : prop,
          )
        : [],
    }));
}

/**
 * Generate unique local ID for guest wishlists
 * @returns {String} Unique local ID
 */
export function generateLocalWishlistId() {
  return `local_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
}
