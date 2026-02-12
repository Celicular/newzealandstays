import axios from "axios";

/**
 * Axios client with pre-configured settings, interceptors, and error handling
 */

// Create axios instance with default configuration
const axiosClient = axios.create({
  baseURL: "https://bookholidayrental.com/api",
  timeout: 10000,
  headers: {
    "Content-Type": "application/json",
  },
  withCredentials: true,
});

/**
 * Request Interceptor
 * Add auth token, custom headers, etc.
 */
axiosClient.interceptors.request.use(
  (config) => {
    // Add auth token if available
    const token = localStorage.getItem("authToken");
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }

    // Add custom headers if needed
    const customHeaders = localStorage.getItem("customHeaders");
    if (customHeaders) {
      try {
        const headers = JSON.parse(customHeaders);
        config.headers = { ...config.headers, ...headers };
      } catch (e) {
        console.warn("Failed to parse custom headers");
      }
    }

    return config;
  },
  (error) => {
    console.error("Request error:", error);
    return Promise.reject(error);
  },
);

/**
 * Response Interceptor
 * Handle responses, errors, and refresh tokens
 */
axiosClient.interceptors.response.use(
  (response) => {
    // Log successful responses in development
    if (import.meta.env.DEV) {
      console.log("API Response:", response);
    }
    return response.data || response;
  },
  (error) => {
    // Handle different error status codes
    if (error.response) {
      const { status, data } = error.response;

      console.error(`API Error [${status}]:`, data);

      switch (status) {
        case 401:
          // Unauthorized - clear auth and redirect to login
          localStorage.removeItem("authToken");
          window.location.href = "/login";
          break;

        case 403:
          // Forbidden - user doesn't have permission
          console.error("Access forbidden");
          break;

        case 404:
          // Not found
          console.error("Resource not found");
          break;

        case 429:
          // Too many requests - rate limited
          console.error("Rate limited - too many requests");
          break;

        case 500:
          // Server error
          console.error("Server error");
          break;

        default:
          console.error("API Error:", data.message || "Unknown error");
      }

      // Return error response data
      return Promise.reject({
        status,
        message: data.message || "An error occurred",
        data,
      });
    } else if (error.request) {
      // Request made but no response received
      console.error("No response from server:", error.request);
      return Promise.reject({
        message: "No response from server. Please check your connection.",
        error,
      });
    } else {
      // Error setting up request
      console.error("Error:", error.message);
      return Promise.reject({
        message: error.message,
        error,
      });
    }
  },
);

export default axiosClient;

/**
 * ========================================
 * API ROUTE FUNCTIONS
 * ========================================
 */

// ============ PROPERTY APIS ============

export const getProperties = (params = {}) =>
  axiosClient.get("/property/view.php", {
    params: { list: 1, limit: 8, ...params },
  });

export const getPropertyDetail = (propertyId) =>
  axiosClient.get(`/property/view.php?id=${propertyId}`);

export const getPropertiesDetails = (propertyIds) =>
  axiosClient.post("/property/get-by-ids.php", { property_ids: propertyIds });

export const getRelevantProperties = (propertyId, limit = 4) =>
  axiosClient.get(
    `/property/relevant.php?property_id=${propertyId}&limit=${limit}`,
  );

export const getHostProperties = (hostId, limit = 2, excludePropertyId = 0) =>
  axiosClient.get(
    `/property/by-host.php?host_id=${hostId}&limit=${limit}&exclude_property_id=${excludePropertyId}`,
  );

export const getHostAllProperties = (hostId) =>
  axiosClient.get(`/property/list.php?host_id=${hostId}`);

export const getFilteredProperties = (filterParams) =>
  axiosClient.post("/property/advanced-filter.php", filterParams);

export const createProperty = (propertyData) =>
  axiosClient.post("/property/create.php", propertyData);

export const updateProperty = (propertyData) =>
  axiosClient.post("/property/update.php", propertyData);

export const deleteProperty = (propertyId) =>
  axiosClient.post("/property/delete.php", { id: propertyId });

export const getPropertyExtras = (propertyId) =>
  axiosClient.get(`/property/get-extras.php?property_id=${propertyId}`);

export const savePropertyExtras = (propertyId, extrasData) =>
  axiosClient.post("/property/save-extras.php", {
    property_id: propertyId,
    ...extrasData,
  });

export const uploadPropertyImage = (propertyId, imageData) => {
  const formData = new FormData();
  formData.append("property_id", propertyId);
  if (imageData.file) {
    formData.append("image", imageData.file);
  } else if (imageData.isRemote) {
    formData.append("is_remote", true);
    formData.append("url", imageData.url);
    formData.append("name", imageData.name);
  }
  if (imageData.isPrimary) formData.append("is_primary", true);
  if (imageData.altText) formData.append("alt_text", imageData.altText);

  return axiosClient.post("/property/upload-image.php", formData, {
    headers: { "Content-Type": "multipart/form-data" },
  });
};

export const uploadPropertyVideo = (propertyId, videoData, videoNumber = 1) => {
  const formData = new FormData();
  formData.append("property_id", propertyId);
  formData.append("video_number", videoNumber);
  formData.append("video", videoData);

  return axiosClient.post("/property/upload-video.php", formData, {
    headers: { "Content-Type": "multipart/form-data" },
  });
};

export const deletePropertyVideo = (propertyId, videoNumber) =>
  axiosClient.post("/property/delete-video.php", {
    property_id: propertyId,
    video_number: videoNumber,
  });

export const addAmenity = (propertyId, amenityId) =>
  axiosClient.post("/property/add-amenity.php", {
    property_id: propertyId,
    amenity_id: amenityId,
  });

export const removeAmenity = (propertyId, amenityId) =>
  axiosClient.delete("/property/add-amenity.php", {
    data: { property_id: propertyId, amenity_id: amenityId },
  });

export const addLandmark = (propertyId, landmarkData) =>
  axiosClient.post("/property/add-landmark.php", {
    property_id: propertyId,
    ...landmarkData,
  });

export const deleteLandmark = (propertyId, landmarkId) =>
  axiosClient.post("/property/delete-landmark.php", {
    property_id: propertyId,
    landmark_id: landmarkId,
  });

export const addHighlight = (propertyId, highlightData) =>
  axiosClient.post("/property/add-highlight.php", {
    property_id: propertyId,
    ...highlightData,
  });

export const savePricing = (propertyId, pricingData) =>
  axiosClient.post("/property/save-pricing.php", {
    property_id: propertyId,
    ...pricingData,
  });

// ============ AUTHENTICATION APIS ============

export const login = (email, password, login_type = "guest") =>
  axiosClient.post("/login.php", { email, password, login_type });

export const register = (
  email,
  password,
  confirmPassword,
  full_name,
  signup_type = "guest",
) =>
  axiosClient.post("/register.php", {
    email,
    password,
    confirmPassword,
    full_name,
    signup_type,
  });

export const verifyOtp = (user_id, otp, isVerified = true) =>
  axiosClient.post("/verify-otp.php", { user_id, otp, isVerified });

export const resendOtp = (user_id) =>
  axiosClient.post("/resend-otp.php", { user_id });

export const completeRegistration = (data) =>
  axiosClient.post("/auth/complete-registration.php", data);

export const logout = () => axiosClient.post("/logout.php");

// ============ WISHLIST APIS ============

export const getWishlists = () => axiosClient.get("/wishlist/fetch_lists.php");

export const createWishlist = (list_name) =>
  axiosClient.post("/wishlist/create_list.php", { list_name });

export const addPropertyToWishlist = (wishlist_id, property_id) =>
  axiosClient.post("/wishlist/add_property.php", { wishlist_id, property_id });

export const removePropertyFromWishlist = (wishlist_id, property_id) =>
  axiosClient.post("/wishlist/remove_property.php", {
    wishlist_id,
    property_id,
  });

export const deleteWishlist = (wishlist_id) =>
  axiosClient.post("/wishlist/delete_list.php", { wishlist_id });

export const syncWishlistsFromLocal = (wishlists) =>
  axiosClient.post("/wishlist/sync_from_local.php", { wishlists });

// ============ USER PROFILE APIS ============

export const getUserProfile = (userId) =>
  axiosClient.get(`/auth/get-profile.php?id=${userId}&guest=true`);

export const getHostProfile = (hostId) =>
  axiosClient.get(`/auth/get-profile.php?id=${hostId}`);

export const updateGuestDetails = (guestData) =>
  axiosClient.post("/auth/update-guest-details.php", guestData);

export const updateHostSettings = (
  userId,
  settingsData,
  profilePhoto = null,
) => {
  if (profilePhoto) {
    const formData = new FormData();
    formData.append("userId", userId);
    formData.append("profilePhoto", profilePhoto);
    Object.keys(settingsData).forEach((key) => {
      formData.append(key, settingsData[key]);
    });

    return axiosClient.post("/auth/update-profile.php", formData, {
      headers: { "Content-Type": "multipart/form-data" },
    });
  }

  return axiosClient.post("/auth/update-profile.php", {
    userId,
    ...settingsData,
  });
};

export const changePassword = (userId, currentPassword, newPassword) =>
  axiosClient.post("/auth/change-password.php", {
    userId,
    currentPassword,
    newPassword,
  });

export const deleteAccount = (userId) =>
  axiosClient.post("/auth/delete-account.php", { userId });

// ============ BOOKING APIS ============

export const getBookings = (type = 'all') => {
  const url = type && type !== 'all' ? `/bookings/list.php?type=${type}` : '/bookings/list.php';
  return axiosClient.get(url);
};

export const getBookingDetail = (bookingId) =>
  axiosClient.get(`/bookings/detail.php?id=${bookingId}`);

export const createBooking = (bookingData) =>
  axiosClient.post("/bookings/create.php", bookingData);

export const acceptBooking = (bookingId) =>
  axiosClient.post("/bookings/accept.php", { booking_id: bookingId });

export const rejectBooking = (bookingId, reason = "") =>
  axiosClient.post("/bookings/reject.php", { booking_id: bookingId, reason });

export const updateBookingPayment = (bookingId, paymentData) =>
  axiosClient.post("/bookings/update-payment.php", {
    booking_id: bookingId,
    ...paymentData,
  });

// ============ REVIEW APIS ============

export const getHostReviews = (rating = null, status = null) => {
  const params = {};
  if (rating) params.rating = rating;
  if (status) params.status = status;
  return axiosClient.get("/property/host-reviews.php", { params });
};

export const getReviewDetail = (reviewId) =>
  axiosClient.get(`/property/review-detail.php?id=${reviewId}`);

export const addReview = (reviewData) =>
  axiosClient.post("/property/add-review.php", reviewData);

export const updateReviewData = (reviewId, reviewData) =>
  axiosClient.post("/property/update-review.php", {
    review_id: reviewId,
    ...reviewData,
  });

export const deleteReview = (reviewId) =>
  axiosClient.post("/property/delete-review.php", { review_id: reviewId });

export const getPropertiesForReview = () =>
  axiosClient.get("/property/list.php?status=approved");

export const updateReviewStatus = (reviewId, status) =>
  axiosClient.post("/property/update-review.php", {
    review_id: reviewId,
    status,
  });

export const approveReview = (reviewId) =>
  updateReviewStatus(reviewId, "approved");

export const rejectReview = (reviewId) =>
  updateReviewStatus(reviewId, "rejected");

// ============ EVENTS APIS ============

export const getEvents = () => axiosClient.get("/events/list.php");

// ============ AMENITIES APIS ============

export const getAmenitiesList = () => axiosClient.get("/amenities/list.php");

// ============ ADMIN APIS ============

export const getAdminPropertyDetail = (propertyId) =>
  axiosClient.get(`/admin/property-detail.php?id=${propertyId}`);

// ============ GENERIC HTTP METHODS ============

export const get = (url, config = {}) => axiosClient.get(url, config);

export const post = (url, data, config = {}) =>
  axiosClient.post(url, data, config);

export const put = (url, data, config = {}) =>
  axiosClient.put(url, data, config);

export const httpDelete = (url, config = {}) => axiosClient.delete(url, config);

// ============ UTILITY FUNCTIONS ============

/**
 * Constructs proper image URLs from relative or absolute paths
 * @param {string} imagePath - Image path (can be relative, absolute, or full URL)
 * @param {boolean} isProfile - Whether it's a profile image (default: false)
 * @returns {string} Full image URL
 */
export const getImageUrl = (imagePath, isProfile = false) => {
  if (!imagePath) return "";

  // If already a full URL, return as is
  if (imagePath.startsWith("http")) {
    return imagePath;
  }

  const baseUrl = "https://bookholidayrental.com";

  // If path already includes uploads/, just prepend base URL
  if (imagePath.includes("uploads/")) {
    return `${baseUrl}/${imagePath}`;
  }

  const type = isProfile ? "profile" : "property";

  // Handle relative paths starting with /
  if (imagePath.startsWith("/")) {
    return `${baseUrl}${imagePath}`;
  }

  // Default construction for other paths
  return `${baseUrl}/uploads/${type}/${imagePath}`;
};
