import { useState, useMemo } from "react";
import { motion } from "motion/react";
import {
  Mail,
  Lock,
  Eye,
  EyeOff,
  ArrowRight,
  User,
  Check,
  X,
} from "lucide-react";
import { authAPI } from "@/utils/authAPI";

export function UserRegister({ onSwitchToLogin, onOTPRequired, returnTo = "/#/" }) {
  const [fullName, setFullName] = useState("");
  const [email, setEmail] = useState("");
  const [password, setPassword] = useState("");
  const [confirmPassword, setConfirmPassword] = useState("");
  const [showPassword, setShowPassword] = useState(false);
  const [showConfirmPassword, setShowConfirmPassword] = useState(false);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState("");
  const [fieldErrors, setFieldErrors] = useState({});

  // Password strength checker
  const passwordStrength = useMemo(() => {
    const checks = {
      length: password.length >= 8,
      uppercase: /[A-Z]/.test(password),
      lowercase: /[a-z]/.test(password),
      number: /[0-9]/.test(password),
    };
    return checks;
  }, [password]);

  const passwordsMatch = password === confirmPassword && password.length > 0;
  const allStrengthsMet = Object.values(passwordStrength).every((v) => v);
  const isFormValid =
    fullName.trim() &&
    email.trim() &&
    password &&
    confirmPassword &&
    passwordsMatch &&
    allStrengthsMet;

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");
    setFieldErrors({});

    if (!isFormValid) {
      setError("Please ensure all requirements are met");
      return;
    }

    setIsLoading(true);

    try {
      const response = await authAPI.register(
        email,
        password,
        fullName,
        "guest",
      );

      if (!response.success) {
        // Handle field-specific errors
        if (response.field) {
          setFieldErrors({ [response.field]: response.message });
          setError(response.message || "Registration failed");
        } else {
          setError(response.message || "Registration failed");
        }
        return;
      }

      const { user_id } = response;

      // Store registration data in sessionStorage
      sessionStorage.setItem("user_id", user_id);
      sessionStorage.setItem("signup_email", email);
      sessionStorage.setItem("signup_fullName", fullName);
      sessionStorage.setItem("signup_role", "guest");
      sessionStorage.setItem("returnTo", returnTo);

      // Proceed to OTP verification
      onOTPRequired?.(user_id);
    } catch (err) {
      setError(err.message || "Registration failed. Please try again.");
      console.error("Registration error:", err);
    } finally {
      setIsLoading(false);
    }
  };

  const StrengthIndicator = ({ met, label }) => (
    <motion.div
      initial={{ opacity: 0, x: -10 }}
      animate={{ opacity: 1, x: 0 }}
      className="flex items-center gap-2 text-sm"
    >
      {met ? (
        <Check className="h-4 w-4 text-green-600" />
      ) : (
        <X className="h-4 w-4 text-muted-foreground" />
      )}
      <span
        className={met ? "text-green-600 font-medium" : "text-muted-foreground"}
      >
        {label}
      </span>
    </motion.div>
  );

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
            Create Account
          </h2>
          <p className="text-muted-foreground">
            Join New Zealand Stays and start exploring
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
          {/* Full Name Field */}
          <div className="relative group">
            <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <User
                className={`h-5 w-5 transition-colors ${fieldErrors.full_name ? "text-red-600" : "text-accent group-focus-within:text-accent"}`}
              />
            </div>
            <input
              type="text"
              value={fullName}
              onChange={(e) => {
                setFullName(e.target.value);
                if (fieldErrors.full_name)
                  setFieldErrors({ ...fieldErrors, full_name: undefined });
              }}
              placeholder="Full name"
              className={`w-full pl-12 pr-4 py-3 rounded-lg border transition-all shadow-sm hover:shadow-md focus:shadow-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 ${
                fieldErrors.full_name
                  ? "border-red-600 focus:ring-red-500/50 focus:border-red-600"
                  : "border-border/40 focus:ring-accent/50 focus:border-accent"
              }`}
            />
            {fieldErrors.full_name && (
              <motion.p
                initial={{ opacity: 0, y: -5 }}
                animate={{ opacity: 1, y: 0 }}
                className="text-red-600 text-sm mt-1"
              >
                {fieldErrors.full_name}
              </motion.p>
            )}
          </div>

          {/* Email Field */}
          <div className="relative group">
            <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <Mail
                className={`h-5 w-5 transition-colors ${fieldErrors.email ? "text-red-600" : "text-accent group-focus-within:text-accent"}`}
              />
            </div>
            <input
              type="email"
              value={email}
              onChange={(e) => {
                setEmail(e.target.value);
                if (fieldErrors.email)
                  setFieldErrors({ ...fieldErrors, email: undefined });
              }}
              placeholder="Email address"
              className={`w-full pl-12 pr-4 py-3 rounded-lg border transition-all shadow-sm hover:shadow-md focus:shadow-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 ${
                fieldErrors.email
                  ? "border-red-600 focus:ring-red-500/50 focus:border-red-600"
                  : "border-border/40 focus:ring-accent/50 focus:border-accent"
              }`}
            />
            {fieldErrors.email && (
              <motion.p
                initial={{ opacity: 0, y: -5 }}
                animate={{ opacity: 1, y: 0 }}
                className="text-red-600 text-sm mt-1"
              >
                {fieldErrors.email}
              </motion.p>
            )}
          </div>

          {/* Password Field */}
          <div className="relative group">
            <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <Lock
                className={`h-5 w-5 transition-colors ${fieldErrors.password ? "text-red-600" : "text-accent group-focus-within:text-accent"}`}
              />
            </div>
            <input
              type={showPassword ? "text" : "password"}
              value={password}
              onChange={(e) => {
                setPassword(e.target.value);
                if (fieldErrors.password)
                  setFieldErrors({ ...fieldErrors, password: undefined });
              }}
              placeholder="Create password"
              className={`w-full pl-12 pr-12 py-3 rounded-lg border transition-all shadow-sm hover:shadow-md focus:shadow-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 ${
                fieldErrors.password
                  ? "border-red-600 focus:ring-red-500/50 focus:border-red-600"
                  : "border-border/40 focus:ring-accent/50 focus:border-accent"
              }`}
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
            {fieldErrors.password && (
              <motion.p
                initial={{ opacity: 0, y: -5 }}
                animate={{ opacity: 1, y: 0 }}
                className="text-red-600 text-sm mt-1"
              >
                {fieldErrors.password}
              </motion.p>
            )}
          </div>

          {/* Password Strength Meter */}
          {password && (
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              className="space-y-3 bg-card/50 p-4 rounded-lg border border-border/20"
            >
              <p className="text-sm font-medium text-foreground">
                Password requirements:
              </p>
              <div className="space-y-2">
                <StrengthIndicator
                  met={passwordStrength.length}
                  label="At least 8 characters"
                />
                <StrengthIndicator
                  met={passwordStrength.uppercase}
                  label="One uppercase letter"
                />
                <StrengthIndicator
                  met={passwordStrength.lowercase}
                  label="One lowercase letter"
                />
                <StrengthIndicator
                  met={passwordStrength.number}
                  label="One number"
                />
              </div>
            </motion.div>
          )}

          {/* Confirm Password Field */}
          <div className="relative group">
            <div className="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
              <Lock
                className={`h-5 w-5 transition-colors ${fieldErrors.confirm_password ? "text-red-600" : "text-accent group-focus-within:text-accent"}`}
              />
            </div>
            <input
              type={showConfirmPassword ? "text" : "password"}
              value={confirmPassword}
              onChange={(e) => {
                setConfirmPassword(e.target.value);
                if (fieldErrors.confirm_password)
                  setFieldErrors({
                    ...fieldErrors,
                    confirm_password: undefined,
                  });
              }}
              placeholder="Confirm password"
              className={`w-full pl-12 pr-12 py-3 rounded-lg border transition-all shadow-sm hover:shadow-md focus:shadow-lg bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-2 ${
                fieldErrors.confirm_password
                  ? "border-red-600 focus:ring-red-500/50 focus:border-red-600"
                  : "border-border/40 focus:ring-accent/50 focus:border-accent"
              }`}
            />
            <button
              type="button"
              onClick={() => setShowConfirmPassword(!showConfirmPassword)}
              className="absolute inset-y-0 right-0 pr-4 flex items-center text-muted-foreground hover:text-foreground transition-colors"
            >
              {showConfirmPassword ? (
                <EyeOff className="h-5 w-5" />
              ) : (
                <Eye className="h-5 w-5" />
              )}
            </button>
            {fieldErrors.confirm_password && (
              <motion.p
                initial={{ opacity: 0, y: -5 }}
                animate={{ opacity: 1, y: 0 }}
                className="text-red-600 text-sm mt-1"
              >
                {fieldErrors.confirm_password}
              </motion.p>
            )}
          </div>

          {/* Password Match Indicator */}
          {confirmPassword && (
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              className={`flex items-center gap-2 text-sm p-2 rounded ${
                passwordsMatch
                  ? "text-green-600 bg-green-50"
                  : "text-red-600 bg-red-50"
              }`}
            >
              {passwordsMatch ? (
                <Check className="h-4 w-4" />
              ) : (
                <X className="h-4 w-4" />
              )}
              {passwordsMatch ? "Passwords match" : "Passwords do not match"}
            </motion.div>
          )}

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
                Creating account...
              </>
            ) : (
              <>
                Create Account
                <ArrowRight className="h-4 w-4 group-hover:translate-x-1 transition-transform" />
              </>
            )}
          </motion.button>
        </form>
      </div>
    </motion.div>
  );
}
