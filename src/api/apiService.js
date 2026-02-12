import axiosClient from "./axiosClient";

/**
 * API Service - Common HTTP methods
 * Provides a clean interface for API calls
 */

const apiService = {
  /**
   * GET request
   */
  get: async (url, config = {}) => {
    try {
      return await axiosClient.get(url, config);
    } catch (error) {
      throw error;
    }
  },

  /**
   * POST request
   */
  post: async (url, data = {}, config = {}) => {
    try {
      return await axiosClient.post(url, data, config);
    } catch (error) {
      throw error;
    }
  },

  /**
   * PUT request
   */
  put: async (url, data = {}, config = {}) => {
    try {
      return await axiosClient.put(url, data, config);
    } catch (error) {
      throw error;
    }
  },

  /**
   * PATCH request
   */
  patch: async (url, data = {}, config = {}) => {
    try {
      return await axiosClient.patch(url, data, config);
    } catch (error) {
      throw error;
    }
  },

  /**
   * DELETE request
   */
  delete: async (url, config = {}) => {
    try {
      return await axiosClient.delete(url, config);
    } catch (error) {
      throw error;
    }
  },

  /**
   * Upload file with FormData
   */
  uploadFile: async (url, file, additionalData = {}) => {
    try {
      const formData = new FormData();
      formData.append("file", file);

      // Add additional fields to FormData
      Object.keys(additionalData).forEach((key) => {
        formData.append(key, additionalData[key]);
      });

      return await axiosClient.post(url, formData, {
        headers: {
          "Content-Type": "multipart/form-data",
        },
      });
    } catch (error) {
      throw error;
    }
  },

  /**
   * Upload multiple files
   */
  uploadFiles: async (url, files, additionalData = {}) => {
    try {
      const formData = new FormData();

      // Add files
      files.forEach((file) => {
        formData.append("files", file);
      });

      // Add additional fields
      Object.keys(additionalData).forEach((key) => {
        formData.append(key, additionalData[key]);
      });

      return await axiosClient.post(url, formData, {
        headers: {
          "Content-Type": "multipart/form-data",
        },
      });
    } catch (error) {
      throw error;
    }
  },

  /**
   * Batch requests
   */
  batch: async (requests = []) => {
    try {
      return await Promise.all(requests);
    } catch (error) {
      throw error;
    }
  },

  /**
   * Download file
   */
  downloadFile: async (url, filename) => {
    try {
      const response = await axiosClient.get(url, {
        responseType: "blob",
      });

      const urlObject = window.URL.createObjectURL(new Blob([response]));
      const link = document.createElement("a");
      link.href = urlObject;
      link.setAttribute("download", filename);
      document.body.appendChild(link);
      link.click();
      link.parentNode.removeChild(link);
      window.URL.revokeObjectURL(urlObject);

      return response;
    } catch (error) {
      throw error;
    }
  },
};

export default apiService;
