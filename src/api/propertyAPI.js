import axiosClient from "./axiosClient";

/**
 * Property API - All property-related endpoints
 */

const propertyAPI = {
  /**
   * Get detailed property information including images, amenities, pricing, etc.
   * @param {number} propertyId - The property ID
   * @returns {Promise} Property detail data
   */
  getPropertyDetail: async (propertyId) => {
    try {
      const response = await axiosClient.get(
        `/property/view.php?id=${propertyId}`,
      );
      return response;
    } catch (error) {
      console.error(`Error fetching property ${propertyId}:`, error);
      throw error;
    }
  },

  /**
   * Get extra property details (seasonal pricing, videos, etc.)
   * @param {number} propertyId - The property ID
   * @returns {Promise} Property extras data
   */
  getPropertyExtras: async (propertyId) => {
    try {
      const response = await axiosClient.get(
        `/property/get-extras.php?property_id=${propertyId}`,
      );
      return response;
    } catch (error) {
      console.error(`Error fetching property extras for ${propertyId}:`, error);
      throw error;
    }
  },

  /**
   * Get relevant/similar properties
   * @param {number} propertyId - The property ID
   * @param {number} limit - Number of similar properties to return (default: 4)
   * @returns {Promise} Array of similar properties
   */
  getRelevantProperties: async (propertyId, limit = 4) => {
    try {
      const response = await axiosClient.get(
        `/property/relevant.php?property_id=${propertyId}&limit=${limit}`,
      );
      return response;
    } catch (error) {
      console.error(
        `Error fetching relevant properties for ${propertyId}:`,
        error,
      );
      throw error;
    }
  },

  /**
   * Get featured properties by type and limit
   * @param {string} type - Property type filter (e.g., 'nz' for New Zealand)
   * @param {number} limit - Number of properties to return (default: 3)
   * @returns {Promise} Array of featured properties
   */
  getFeaturedProperties: async (type = "nz", limit = 3) => {
    try {
      const response = await axiosClient.get(
        `/property/view.php?list=1&limit=${limit}&type=${type}`,
      );
      return response;
    } catch (error) {
      console.error(
        `Error fetching featured properties (type: ${type}, limit: ${limit}):`,
        error,
      );
      throw error;
    }
  },

  /**
   * Get special offers and seasonal deals
   * @param {string} type - Property type filter (e.g., 'nz' for New Zealand)
   * @returns {Promise} Array of properties with special pricing
   */
  getSpecialOffers: async (type = "nz") => {
    try {
      const response = await axiosClient.get(
        `/property/listspecials.php?type=${type}`,
      );
      return response;
    } catch (error) {
      console.error(`Error fetching special offers (type: ${type}):`, error);
      throw error;
    }
  },
};

export default propertyAPI;
