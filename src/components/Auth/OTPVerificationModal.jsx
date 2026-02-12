import { useState, useEffect, useRef } from "react";
import { motion } from "motion/react";
import { Mail, RotateCcw } from "lucide-react";
import { authAPI } from "@/utils/authAPI";

export function OTPVerificationModal({
  userId,
  email,
  onOTPVerified,
  onBackToRegister,
  returnTo = "/#/",
}) {
  const [otp, setOtp] = useState(["", "", "", "", "", ""]);
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState("");
  const [timeLeft, setTimeLeft] = useState(60);
  const [canResend, setCanResend] = useState(false);
  const inputRefs = useRef([]);

  // Countdown timer
  useEffect(() => {
    if (timeLeft <= 0) {
      setCanResend(true);
      return;
    }

    const timer = setTimeout(() => setTimeLeft(timeLeft - 1), 1000);
    return () => clearTimeout(timer);
  }, [timeLeft]);

  const handleOtpChange = (index, value) => {
    if (!/^\d*$/.test(value)) return;

    const newOtp = [...otp];
    newOtp[index] = value;
    setOtp(newOtp);

    // Auto-focus to next input
    if (value && index < 5) {
      inputRefs.current[index + 1]?.focus();
    }
  };

  const handleKeyDown = (index, e) => {
    if (e.key === "Backspace" && !otp[index] && index > 0) {
      inputRefs.current[index - 1]?.focus();
    }
  };

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");

    const otpCode = otp.join("");
    if (otpCode.length !== 6) {
      setError("Please enter all 6 digits");
      return;
    }

    setIsLoading(true);

    try {
      const response = await authAPI.verifyOtp(userId, otpCode);

      if (!response.success) {
        throw new Error(response.message || "OTP verification failed");
      }

      sessionStorage.setItem("returnTo", returnTo);
      onOTPVerified?.();
    } catch (err) {
      setError(err.message || "Invalid OTP. Please try again.");
      console.error("OTP verification error:", err);
    } finally {
      setIsLoading(false);
    }
  };

  const handleResend = async () => {
    setError("");
    setIsLoading(true);

    try {
      const response = await authAPI.resendOtp(userId);

      if (!response.success) {
        throw new Error(response.message || "Failed to resend OTP");
      }

      setOtp(["", "", "", "", "", ""]);
      setTimeLeft(60);
      setCanResend(false);
    } catch (err) {
      setError(err.message || "Failed to resend OTP");
      console.error("Resend OTP error:", err);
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
          <div className="w-16 h-16 bg-accent/10 rounded-full flex items-center justify-center mx-auto mb-4">
            <Mail className="h-8 w-8 text-accent" />
          </div>
          <h2 className="text-3xl font-serif font-bold text-foreground mb-2">
            Verify Email
          </h2>
          <p className="text-muted-foreground">
            We sent a code to{" "}
            <span className="font-medium text-foreground">{email}</span>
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
        <form onSubmit={handleSubmit} className="space-y-6">
          {/* OTP Input Fields */}
          <div className="flex gap-3 justify-center">
            {otp.map((digit, index) => (
              <motion.input
                key={index}
                ref={(el) => (inputRefs.current[index] = el)}
                type="text"
                value={digit}
                onChange={(e) => handleOtpChange(index, e.target.value)}
                onKeyDown={(e) => handleKeyDown(index, e)}
                maxLength="1"
                inputMode="numeric"
                initial={{ scale: 0.8, opacity: 0 }}
                animate={{ scale: 1, opacity: 1 }}
                transition={{ delay: index * 0.05 }}
                className="w-12 h-12 text-center text-2xl font-semibold rounded-lg border border-border/40 bg-background text-foreground focus:outline-none focus:ring-2 focus:ring-accent/50 focus:border-accent focus:bg-accent/5 transition-all shadow-md hover:shadow-lg focus:shadow-lg"
              />
            ))}
          </div>

          {/* Timer and Resend */}
          <div className="text-center">
            {canResend ? (
              <motion.button
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                type="button"
                onClick={handleResend}
                disabled={isLoading}
                className="inline-flex items-center gap-2 px-4 py-2 text-accent hover:text-accent/80 font-medium disabled:opacity-50 disabled:cursor-not-allowed"
              >
                <RotateCcw className="h-4 w-4" />
                Resend OTP
              </motion.button>
            ) : (
              <p className="text-muted-foreground text-sm">
                Resend code in{" "}
                <span className="font-semibold text-accent">{timeLeft}s</span>
              </p>
            )}
          </div>

          {/* Submit Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            type="submit"
            disabled={isLoading || otp.join("").length !== 6}
            className="w-full py-3 px-4 bg-gradient-to-r from-accent to-accent/80 hover:from-accent/90 hover:to-accent/70 disabled:opacity-50 disabled:cursor-not-allowed text-primary font-semibold rounded-lg transition-all duration-300 flex items-center justify-center"
          >
            {isLoading ? (
              <>
                <motion.div
                  animate={{ rotate: 360 }}
                  transition={{ repeat: Infinity, duration: 1 }}
                  className="w-5 h-5 border-2 border-primary border-t-transparent rounded-full"
                />
              </>
            ) : (
              "Verify Email"
            )}
          </motion.button>

          {/* Back Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            type="button"
            onClick={onBackToRegister}
            className="w-full py-3 px-4 border border-border/30 hover:border-accent hover:bg-accent/5 text-foreground font-semibold rounded-lg transition-all duration-300"
          >
            Back
          </motion.button>
        </form>
      </div>
    </motion.div>
  );
}
