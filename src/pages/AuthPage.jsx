import { useState, useEffect } from "react";
import { motion } from "motion/react";
import { useSearchParams } from "react-router-dom";
import { UserLogin } from "@/components/Auth/UserLogin";
import { UserRegister } from "@/components/Auth/UserRegister";
import { OTPVerificationModal } from "@/components/Auth/OTPVerificationModal";
import { GuestDetailsModal } from "@/components/Auth/GuestDetailsModal";

export function AuthPage() {
  const [searchParams] = useSearchParams();
  const initialMode = searchParams.get("mode") || "login";
  const returnTo = searchParams.get("returnTo") || "/#/";
  const [mode, setMode] = useState(initialMode);
  const [step, setStep] = useState("form"); // form, otp, details
  const [userId, setUserId] = useState(null);
  const [email, setEmail] = useState(null);

  // Sync mode with URL
  useEffect(() => {
    const newMode = searchParams.get("mode") || "login";
    setMode(newMode);
    setStep("form");
  }, [searchParams]);

  const handleOTPRequired = (id, userEmail) => {
    setUserId(id);
    setEmail(userEmail);
    setStep("otp");
  };

  const handleOTPVerified = () => {
    sessionStorage.setItem("returnTo", returnTo);
    setStep("details");
  };

  return (
    <div className="min-h-screen w-full bg-gradient-to-br from-background via-background to-card/30 relative overflow-hidden">
      {/* Animated Background Elements */}
      <motion.div
        className="absolute top-0 left-0 w-96 h-96 bg-accent/5 rounded-full blur-3xl"
        animate={{
          y: [0, 30, 0],
          x: [0, 20, 0],
        }}
        transition={{
          duration: 8,
          repeat: Infinity,
          ease: "easeInOut",
        }}
      />
      <motion.div
        className="absolute bottom-0 right-0 w-96 h-96 bg-accent/5 rounded-full blur-3xl"
        animate={{
          y: [0, -30, 0],
          x: [0, -20, 0],
        }}
        transition={{
          duration: 10,
          repeat: Infinity,
          ease: "easeInOut",
        }}
      />

      {/* Main Container */}
      <div className="relative z-10 min-h-screen flex flex-col items-center justify-center px-4 py-8">
        {/* Header with Logo and Title */}
        <motion.div
          initial={{ opacity: 0, y: -40 }}
          animate={{ opacity: 1, y: 0 }}
          transition={{ duration: 0.6, delay: 0.1 }}
          className="text-center mb-12"
        >
          {/* Logo */}
          <motion.div
            animate={{
              y: [0, -10, 0],
            }}
            transition={{
              duration: 3,
              repeat: Infinity,
              ease: "easeInOut",
            }}
            className="mb-6 flex justify-center"
          >
            <motion.img
              src="/logo nobg.png"
              alt="Rely On Us"
              className="h-24 w-auto"
              whileHover={{ scale: 1.05 }}
              transition={{ type: "spring", stiffness: 300 }}
            />
          </motion.div>

          {/* Title */}
          <motion.h1
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 0.3 }}
            className="text-4xl md:text-5xl font-serif font-bold text-foreground mb-2"
          >
            New Zealand Stays
          </motion.h1>
          <motion.p
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            transition={{ delay: 0.4 }}
            className="text-lg text-muted-foreground max-w-md"
          >
            Your trusted partner for unforgettable New Zealand experiences
          </motion.p>
        </motion.div>

        {/* Mode Tabs */}
        {step === "form" && (
          <motion.div
            initial={{ opacity: 0, y: 10 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.4, delay: 0.5 }}
            className="inline-flex gap-2 mb-12 bg-card/50 backdrop-blur-sm p-1.5 rounded-full border border-border/30"
          >
            {["login", "register"].map((m) => (
              <motion.button
                key={m}
                onClick={() => {
                  setMode(m);
                  window.history.replaceState(null, "", `/#/auth?mode=${m}`);
                }}
                whileHover={{ scale: 1.02 }}
                whileTap={{ scale: 0.98 }}
                className={`px-8 py-2.5 rounded-full font-semibold transition-all duration-300 ${
                  mode === m
                    ? "bg-accent text-primary shadow-lg"
                    : "text-foreground hover:text-accent"
                }`}
              >
                {m === "login" ? "Sign In" : "Create Account"}
              </motion.button>
            ))}
          </motion.div>
        )}

        {/* Content Container */}
        <motion.div
          key={`${step}-${mode}`}
          initial={{ opacity: 0, x: 20 }}
          animate={{ opacity: 1, x: 0 }}
          exit={{ opacity: 0, x: -20 }}
          transition={{ duration: 0.4 }}
          className="w-full max-w-md"
        >
          {step === "form" && mode === "login" && (
            <UserLogin onOTPRequired={(id) => handleOTPRequired(id, null)} />
          )}

          {step === "form" && mode === "register" && (
            <UserRegister
              onOTPRequired={(id) => {
                const regEmail = sessionStorage.getItem("signup_email");
                handleOTPRequired(id, regEmail);
              }}
            />
          )}

          {step === "otp" && (
            <OTPVerificationModal
              userId={userId}
              email={email}
              onOTPVerified={handleOTPVerified}
              onBackToRegister={() => setStep("form")}
            />
          )}

          {step === "details" && (
            <GuestDetailsModal onBackToOTP={() => setStep("otp")} />
          )}
        </motion.div>

        {/* Footer */}
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ delay: 1 }}
          className="absolute bottom-6 text-center text-sm text-muted-foreground"
        >
          <p>
            © 2026 New Zealand Stays. All rights reserved. |
            <a href="/#/" className="hover:text-accent transition-colors ml-1">
              Back to Home
            </a>
          </p>
        </motion.div>
      </div>
    </div>
  );
}

export default AuthPage;
