import { useState } from "react";
import { motion } from "motion/react";
import { Mail, Lock, Eye, EyeOff, ArrowRight } from "lucide-react";
import { useAuth } from "@/context/AuthContext";
import { useWishlist } from "@/context/WishlistContext";
import { authAPI } from "@/utils/authAPI";

export function UserLogin({ onSwitchToRegister, onOTPRequired, returnTo = "/#/" }) {
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});
  const { login } = useAuth();
  const { syncLocalWishlists } = useWishlist();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");
    setFieldErrors({});
    setIsLoading(true);

    try {
      if (!email || !password) {
        throw new Error("Please fill in all fields");
      }

      const response = await authAPI.login(email, password, "guest");

      // Check if login failed
      if (!response.success) {
        // Check if this is a role mismatch error
        const isRoleMismatch =
          response.message?.includes("accounts can login here") ||
          response.message?.includes("registered as admin") ||
          response.message?.includes("registered as host") ||
          response.message?.includes("registered as guest");

        // Only set field errors for non-role-mismatch errors
        if (!isRoleMismatch && response.field) {
          setFieldErrors({ [response.field]: response.message });
        }

        // Strip the account type info from role mismatch messages
        let displayMessage = response.message;
        if (isRoleMismatch) {
          displayMessage = response.message.split(". This account")[0] + ".";
        }

        // Always show error message in the main error box
        setError(displayMessage || "Login failed");
        return;
      }

      const { user_id, role, full_name } = response;

      // Check if verification is required
      if (response.requires_verification) {
        sessionStorage.setItem("user_id", user_id);
        sessionStorage.setItem("signup_email", email);
        sessionStorage.setItem("signup_fullName", full_name);
        sessionStorage.setItem("signup_role", "guest");
        sessionStorage.setItem("returnTo", returnTo);
        onOTPRequired?.(user_id);
      } else {
        // Direct login - successful
        login("guest", {
          email,
          name: full_name,
          user_id,
          role,
        });

        // Sync local wishlists to database
        await syncLocalWishlists();

        window.location.href = returnTo;
      }
    } catch (err) {
      // Handle network or unexpected errors
      console.error("Login error:", err);
      setError(err?.message || "Login failed. Please try again.");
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
            Welcome Back
          </h2>
          <p className="text-muted-foreground">
            Sign in to your account to continue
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
          {/* Email Field */}
          <div className="relative group">
            <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <Mail className="h-5 w-5 transition-colors text-accent group-focus-within:text-accent" />
            </div>
            <input
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="Enter your email"
              className="w-full pl-12 pr-4 py-3 rounded-lg border transition-all shadow-sm hover:shadow-md focus:shadow-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 border-border/40 focus:ring-accent/50 focus:border-accent"
            />
          </div>

          {/* Password Field */}
          <div className="relative group">
            <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <Lock className="h-5 w-5 transition-colors text-accent group-focus-within:text-accent" />
            </div>
            <input
              type={showPassword ? "text" : "password"}
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="Enter your password"
              className="w-full pl-12 pr-12 py-3 rounded-lg border transition-all shadow-sm hover:shadow-md focus:shadow-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 border-border/40 focus:ring-accent/50 focus:border-accent"
            />
            <button
              type="button"
              onClick={() => setShowPassword(!showPassword)}
              className="absolute inset-y-0 right-0 pr-4 flex items-center text-muted-foreground hover:text-foreground transition-colors"
            >
              {showPassword ? (
                <EyeOff className="h-5 w-5" />
              ) : (
                <Eye className="h-5 w-5" />
              )}
            </button>
          </div>

          {/* Submit Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            type="submit"
            disabled={isLoading}
            className="w-full py-3 px-4 bg-gradient-to-r from-accent to-accent/80 hover:from-accent/90 hover:to-accent/70 disabled:opacity-50 disabled:cursor-not-allowed text-primary font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2 group"
          >
            {isLoading ? (
              <>
                <motion.div
                  animate={{ rotate: 360 }}
                  transition={{ repeat: Infinity, duration: 1 }}
                  className="w-5 h-5 border-2 border-primary border-t-transparent rounded-full"
                />
                Signing in...
              </>
            ) : (
              <>
                Sign In
                <ArrowRight className="h-4 w-4 group-hover:translate-x-1 transition-transform" />
              </>
            )}
          </motion.button>
        </form>
      </div>
    </motion.div>
  );
}
