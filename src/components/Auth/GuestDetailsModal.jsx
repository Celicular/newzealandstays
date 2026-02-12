import { useState } from "react";
import { motion } from "motion/react";
import {
  Phone,
  MapPin,
  MapPinned,
  Building2,
  Globe,
  FileText,
  ArrowRight,
} from "lucide-react";
import { useAuth } from "@/context/AuthContext";
import { useWishlist } from "@/context/WishlistContext";
import { authAPI } from "@/utils/authAPI";

const FormField = ({ icon: Icon, label, required = true, ...props }) => (
  <div className="relative group">
    <label className="block text-sm font-medium text-foreground mb-2">
      {label}
      {required && <span className="text-red-600 ml-1">*</span>}
    </label>
    <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none pt-8">
      <Icon className="h-5 w-5 text-accent group-focus-within:text-accent transition-colors" />
    </div>
    <input
      {...props}
      className="w-full pl-12 pr-4 py-3 rounded-lg border border-border/40 bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent/50 focus:border-accent transition-all shadow-sm hover:shadow-md focus:shadow-lg"
    />
  </div>
);

export function GuestDetailsModal({ onBackToOTP, userId, email, returnTo = "/#/" }) {
  const [phone, setPhone] = useState("");
  const [address, setAddress] = useState("");
  const [city, setCity] = useState("");
  const [pinCode, setPinCode] = useState("");
  const [country, setCountry] = useState("");
  const [bio, setBio] = useState("");
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState("");
  const { login } = useAuth();
  const { syncLocalWishlists } = useWishlist();

  const isFormValid =
    phone.trim() &&
    address.trim() &&
    city.trim() &&
    pinCode.trim() &&
    country.trim();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");

    if (!isFormValid) {
      setError("Please fill in all required fields");
      return;
    }

    setIsLoading(true);

    try {
      // Get user data from sessionStorage
      const userId = sessionStorage.getItem("user_id");
      const email = sessionStorage.getItem("signup_email");
      const fullName = sessionStorage.getItem("signup_fullName");

      if (!userId || !email || !fullName) {
        throw new Error("Session data missing. Please start over.");
      }

      // Call complete registration API
      const response = await authAPI.completeRegistration({
        user_id: userId,
        phone,
        address,
        city,
        pin_code: pinCode,
        country,
        bio: bio || null,
      });

      if (!response.success) {
        throw new Error(response.message || "Failed to complete registration");
      }

      // Save to localStorage
      localStorage.setItem(
        "bhr_auth",
        JSON.stringify({
          user_id: userId,
          role: "guest",
          logged_in: true,
          timestamp: Date.now(),
        }),
      );

      // Update auth context
      login("guest", {
        email,
        name: fullName,
        user_id: userId,
        role: "guest",
      });

      // Sync local wishlists to database
      await syncLocalWishlists();

      // Get returnTo from sessionStorage or use passed parameter
      const redirectUrl = sessionStorage.getItem("returnTo") || returnTo;

      // Clear sessionStorage
      sessionStorage.clear();

      // Redirect to the returnTo URL or home
      window.location.href = redirectUrl;
    } catch (err) {
      setError(err.message || "Failed to complete registration");
      console.error("Complete registration error:", err);
    } finally {
      setIsLoading(false);
    }
  };

  return (
    <motion.div
      initial={{ opacity: 0, y: 20 }}
      animate={{ opacity: 1, y: 0 }}
      transition={{ duration: 0.5 }}
      className="w-full max-w-md"
    >
      <div className="space-y-6">
        {/* Heading */}
        <div className="text-center mb-8">
          <h2 className="text-3xl font-serif font-bold text-foreground mb-2">
            Complete Your Profile
          </h2>
          <p className="text-muted-foreground">
            Just a few more details to get started
          </p>
        </div>

        {/* Error Message */}
        {error && (
          <motion.div
            initial={{ opacity: 0, scale: 0.9 }}
            animate={{ opacity: 1, scale: 1 }}
            className="p-4 bg-red-50 border border-red-200 rounded-lg"
          >
            <p className="text-red-600 text-sm">{error}</p>
          </motion.div>
        )}

        {/* Form */}
        <form onSubmit={handleSubmit} className="space-y-4">
          {/* Phone Field */}
          <FormField
            icon={Phone}
            label="Phone Number"
            type="tel"
            value={phone}
            onChange={(e) => setPhone(e.target.value)}
            placeholder="+1 (555) 123-4567"
          />

          {/* Address Field */}
          <FormField
            icon={MapPin}
            label="Address"
            type="text"
            value={address}
            onChange={(e) => setAddress(e.target.value)}
            placeholder="Street address"
          />

          {/* City Field */}
          <FormField
            icon={MapPinned}
            label="City"
            type="text"
            value={city}
            onChange={(e) => setCity(e.target.value)}
            placeholder="Your city"
          />

          {/* PIN Code Field */}
          <FormField
            icon={Building2}
            label="PIN Code"
            type="text"
            value={pinCode}
            onChange={(e) => setPinCode(e.target.value)}
            placeholder="Postal code"
          />

          {/* Country Field */}
          <FormField
            icon={Globe}
            label="Country"
            type="text"
            value={country}
            onChange={(e) => setCountry(e.target.value)}
            placeholder="Your country"
          />

          {/* Bio Field (Optional) */}
          <div className="space-y-2">
            <label className="block text-sm font-medium text-foreground">
              <FileText className="h-4 w-4 inline mr-2 text-accent" />
              Bio{" "}
              <span className="text-muted-foreground text-xs">(optional)</span>
            </label>
            <textarea
              value={bio}
              onChange={(e) => setBio(e.target.value)}
              placeholder="Tell us about yourself..."
              rows="3"
              className="w-full px-4 py-3 rounded-lg border border-border/40 bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 focus:ring-accent/50 focus:border-accent transition-all resize-none shadow-sm hover:shadow-md focus:shadow-lg"
            />
          </div>

          {/* Submit Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            type="submit"
            disabled={isLoading || !isFormValid}
            className="w-full py-3 px-4 bg-gradient-to-r from-accent to-accent/80 hover:from-accent/90 hover:to-accent/70 disabled:opacity-50 disabled:cursor-not-allowed text-primary font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2 group"
          >
            {isLoading ? (
              <>
                <motion.div
                  animate={{ rotate: 360 }}
                  transition={{ repeat: Infinity, duration: 1 }}
                  className="w-5 h-5 border-2 border-primary border-t-transparent rounded-full"
                />
                Completing signup...
              </>
            ) : (
              <>
                Complete Signup
                <ArrowRight className="h-4 w-4 group-hover:translate-x-1 transition-transform" />
              </>
            )}
          </motion.button>

          {/* Back Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            type="button"
            onClick={onBackToOTP}
            className="w-full py-3 px-4 border border-border/30 hover:border-accent hover:bg-accent/5 text-foreground font-semibold rounded-lg transition-all duration-300"
          >
            Back
          </motion.button>
        </form>
      </div>
    </motion.div>
  );
}
