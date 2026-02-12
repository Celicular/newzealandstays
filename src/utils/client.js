/**
 * Wishlist API Client
 * Wrapper around axiosClient for all wishlist operations
 * Provides clean API interface: api.getWishlists(), api.addPropertyToWishlist(), etc.
 */

import {
  getWishlists as getWishlistsAPI,
  createWishlist as createWishlistAPI,
  addPropertyToWishlist as addPropertyToWishlistAPI,
  removePropertyFromWishlist as removePropertyFromWishlistAPI,
  deleteWishlist as deleteWishlistAPI,
  syncWishlistsFromLocal as syncWishlistsFromLocalAPI,
  getPropertyDetail,
  getPropertiesDetails,
} from "@/api/axiosClient";

/**
 * Wishlist API Client
 * All methods return objects with { success, data, message } format
 */
export const api = {
  /**
   * Fetch all wishlists for logged-in user
   * @returns {Promise<Object>} { success: boolean, data: wishlists[], message: string }
   */
  async getWishlists() {
    try {
      const response = await getWishlistsAPI();
      return {
        success: response?.success || false,
        data: response?.data?.lists || response?.lists || [],
        message: response?.message || "Wishlists fetched successfully",
      };
    } catch (error) {
      console.error("Error fetching wishlists:", error);
      return {
        success: false,
        data: [],
        message: error?.message || "Failed to fetch wishlists",
      };
    }
  },

  /**
   * Create a new wishlist
   * @param {string} name - Name of the wishlist
   * @returns {Promise<Object>} { success: boolean, listId: string, message: string }
   */
  async createWishlist(name) {
    try {
      const response = await createWishlistAPI(name);
      return {
        success: response?.success || false,
        listId: response?.data?.list_id || response?.list_id || null,
        message: response?.message || "Wishlist created successfully",
      };
    } catch (error) {
      console.error("Error creating wishlist:", error);
      return {
        success: false,
        listId: null,
        message: error?.message || "Failed to create wishlist",
      };
    }
  },

  /**
   * Add property to a wishlist
   * @param {number} wishlistId - ID of the wishlist
   * @param {number} propertyId - ID of the property to add
   * @returns {Promise<Object>} { success: boolean, message: string }
   */
  async addPropertyToWishlist(wishlistId, propertyId) {
    try {
      const response = await addPropertyToWishlistAPI(wishlistId, propertyId);
      return {
        success: response?.success || false,
        message: response?.message || "Property added to wishlist",
      };
    } catch (error) {
      console.error("Error adding property to wishlist:", error);
      return {
        success: false,
        message: error?.message || "Failed to add property to wishlist",
      };
    }
  },

  /**
   * Remove property from a wishlist
   * @param {number} wishlistId - ID of the wishlist
   * @param {number} propertyId - ID of the property to remove
   * @returns {Promise<Object>} { success: boolean, message: string }
   */
  async removePropertyFromWishlist(wishlistId, propertyId) {
    try {
      const response = await removePropertyFromWishlistAPI(
        wishlistId,
        propertyId,
      );
      return {
        success: response?.success || false,
        message: response?.message || "Property removed from wishlist",
      };
    } catch (error) {
      console.error("Error removing property from wishlist:", error);
      return {
        success: false,
        message: error?.message || "Failed to remove property from wishlist",
      };
    }
  },

  /**
   * Delete an entire wishlist
   * @param {number} wishlistId - ID of the wishlist to delete
   * @returns {Promise<Object>} { success: boolean, message: string }
   */
  async deleteWishlist(wishlistId) {
    try {
      const response = await deleteWishlistAPI(wishlistId);
      return {
        success: response?.success || false,
        message: response?.message || "Wishlist deleted successfully",
      };
    } catch (error) {
      console.error("Error deleting wishlist:", error);
      return {
        success: false,
        message: error?.message || "Failed to delete wishlist",
      };
    }
  },

  /**
   * Sync local guest wishlists to database (on login)
   * @param {Array} wishlists - Formatted wishlists from localStorage
   * @returns {Promise<Object>} { success: boolean, message: string }
   */
  async syncWishlistsFromLocal(wishlists) {
    try {
      const response = await syncWishlistsFromLocalAPI(wishlists);
      return {
        success: response?.success || false,
        message:
          response?.message || "Wishlists synced successfully from local",
      };
    } catch (error) {
      console.error("Error syncing wishlists from local:", error);
      return {
        success: false,
        message: error?.message || "Failed to sync wishlists from local",
      };
    }
  },

  /**
   * Get property details (single or batch)
   * @param {number|Array} propertyIds - Single property ID or array of IDs
   * @returns {Promise<Object>} { success: boolean, data: property/properties, message: string }
   */
  async getPropertyDetails(propertyIds) {
    try {
      const isArray = Array.isArray(propertyIds);
      const response = isArray
        ? await getPropertiesDetails(propertyIds)
        : await getPropertyDetail(propertyIds);

      return {
        success: response?.success || false,
        data: response?.data || null,
        message: response?.message || "Property details fetched successfully",
      };
    } catch (error) {
      console.error("Error fetching property details:", error);
      return {
        success: false,
        data: null,
        message: error?.message || "Failed to fetch property details",
      };
    }
  },
};

export default api;
