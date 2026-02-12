import { motion } from "motion/react";
import { LogIn, UserPlus, X } from "lucide-react";

export function AuthChoiceModal({ isOpen, onClose }) {
  if (!isOpen) return null;

  return (
    <motion.div
      initial={{ opacity: 0 }}
      animate={{ opacity: 1 }}
      exit={{ opacity: 0 }}
      onClick={onClose}
      className="fixed inset-0 z-50 bg-black/50 backdrop-blur-sm flex items-center justify-center p-4"
    >
      <motion.div
        initial={{ scale: 0.95, opacity: 0 }}
        animate={{ scale: 1, opacity: 1 }}
        onClick={(e) => e.stopPropagation()}
        className="bg-background rounded-2xl shadow-2xl max-w-md w-full p-8"
      >
        {/* Close Button */}
        <button
          onClick={onClose}
          className="absolute top-4 right-4 p-2 hover:bg-card rounded-lg transition-colors"
        >
          <X className="h-5 w-5 text-muted-foreground" />
        </button>

        {/* Content */}
        <div className="text-center mb-8">
          <h2 className="text-2xl font-serif font-bold text-foreground mb-2">
            Welcome to New Zealand Stays
          </h2>
          <p className="text-muted-foreground">
            Sign in to your account or create a new one
          </p>
        </div>

        {/* Buttons */}
        <div className="space-y-3">
          {/* Login Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            onClick={() => {
              window.location.href = "/#/auth?mode=login";
              onClose();
            }}
            className="w-full py-3 px-4 bg-gradient-to-r from-accent to-accent/80 hover:from-accent/90 hover:to-accent/70 text-primary font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2 group"
          >
            <LogIn className="h-5 w-5" />
            Sign In
          </motion.button>

          {/* Register Button */}
          <motion.button
            whileHover={{ scale: 1.02 }}
            whileTap={{ scale: 0.98 }}
            onClick={() => {
              window.location.href = "/#/auth?mode=register";
              onClose();
            }}
            className="w-full py-3 px-4 border border-border/30 hover:border-accent hover:bg-accent/5 text-foreground font-semibold rounded-lg transition-all duration-300 flex items-center justify-center gap-2"
          >
            <UserPlus className="h-5 w-5" />
            Create Account
          </motion.button>
        </div>
      </motion.div>
    </motion.div>
  );
}
