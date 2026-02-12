import { axiosClient } from "@/api";

/**
 * Auth API utilities using axiosClient
 */
export const authAPI = {
  /**
   * Register a new user
   */
  register: async (email, password, fullName, role = "guest") => {
    try {
      const response = await axiosClient.post("/register.php", {
        email,
        password,
        full_name: fullName,
        role,
      });
      return response.data || response;
    } catch (error) {
      return (
        error.response?.data || {
          success: false,
          message: error.message || "Registration failed",
        }
      );
    }
  },

  /**
   * Login user
   */
  login: async (email, password, role = "guest") => {
    try {
      const response = await axiosClient.post("/login.php", {
        email,
        password,
        role,
      });
      return response.data || response;
    } catch (error) {
      return (
        error.response?.data || {
          success: false,
          message: error.message || "Login failed",
        }
      );
    }
  },

  /**
   * Verify OTP
   */
  verifyOtp: async (userId, otp) => {
    try {
      const response = await axiosClient.post("/verify-otp.php", {
        user_id: userId,
        otp,
      });
      return response.data || response;
    } catch (error) {
      return (
        error.response?.data || {
          success: false,
          message: error.message || "OTP verification failed",
        }
      );
    }
  },

  /**
   * Resend OTP
   */
  resendOtp: async (userId) => {
    try {
      const response = await axiosClient.post("/resend-otp.php", {
        user_id: userId,
      });
      return response.data || response;
    } catch (error) {
      return (
        error.response?.data || {
          success: false,
          message: error.message || "Failed to resend OTP",
        }
      );
    }
  },

  /**
   * Complete registration with guest details
   */
  completeRegistration: async (details) => {
    try {
      const response = await axiosClient.post(
        "/auth/complete-registration.php",
        details,
      );
      return response.data || response;
    } catch (error) {
      return (
        error.response?.data || {
          success: false,
          message: error.message || "Failed to complete registration",
        }
      );
    }
  },

  /**
   * Logout user
   */
  logout: async () => {
    try {
      const response = await axiosClient.post("/logout.php");
      return response.data || response;
    } catch (error) {
      return (
        error.response?.data || {
          success: false,
          message: error.message || "Logout failed",
        }
      );
    }
  },
};
