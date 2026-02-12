/**
 * CreateWishlistModal
 * Modal to create a new wishlist with validation
 * Design: Matches website theme with gradient header and smooth animations
 */

import { useState } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { X, Plus } from "lucide-react";
import { useWishlist } from "@/context/WishlistContext";

export function CreateWishlistModal({ isOpen, onClose, onSuccess }) {
  const [listName, setListName] = useState("");
  const [isLoading, setIsLoading] = useState(false);
  const [error, setError] = useState("");
  const { createWishlist } = useWishlist();

  const handleSubmit = async (e) => {
    e.preventDefault();
    setError("");

    if (!listName.trim()) {
      setError("Please enter a wishlist name");
      return;
    }

    if (listName.trim().length < 2) {
      setError("Wishlist name must be at least 2 characters");
      return;
    }

    if (listName.trim().length > 50) {
      setError("Wishlist name must be less than 50 characters");
      return;
    }

    setIsLoading(true);
    const result = await createWishlist(listName.trim());

    if (result.success) {
      setListName("");
      onSuccess?.(result.listId);
      onClose();
    } else {
      setError(result.message || "Failed to create wishlist");
    }

    setIsLoading(false);
  };

  const handleClose = () => {
    setListName("");
    setError("");
    onClose();
  };

  return (
    <AnimatePresence>
      {isOpen && (
        <>
          {/* Backdrop */}
          <motion.div
            initial={{ opacity: 0 }}
            animate={{ opacity: 1 }}
            exit={{ opacity: 0 }}
            onClick={handleClose}
            className="fixed inset-0 bg-black/40 dark:bg-black/60 backdrop-blur-sm z-40"
          />

          {/* Modal */}
          <motion.div
            initial={{ opacity: 0, scale: 0.95, y: 20 }}
            animate={{ opacity: 1, scale: 1, y: 0 }}
            exit={{ opacity: 0, scale: 0.95, y: 20 }}
            transition={{ duration: 0.3, ease: [0.22, 1, 0.36, 1] }}
            className="fixed inset-0 flex items-center justify-center z-50 px-4 py-4"
          >
            <div className="w-full max-w-md !bg-background rounded-[1.5rem] shadow-2xl overflow-hidden flex flex-col">
              {/* Header with Gradient */}
              <div className="relative py-6 px-6 bg-gradient-to-r from-background to-background">
                <div className="flex items-center justify-between">
                  <div className="flex items-center gap-3">
                    <div className="p-2 rounded-full bg-accent/20">
                      <Plus size={20} className="text-accent" />
                    </div>
                    <div>
                      <h2
                        className="text-xl font-bold text-foreground"
                        style={{ fontFamily: "var(--font-serif)" }}
                      >
                        New Wishlist
                      </h2>
                      <p className="text-xs text-muted">
                        Save your favorite properties
                      </p>
                    </div>
                  </div>
                  <motion.button
                    whileHover={{ rotate: 90 }}
                    whileTap={{ scale: 0.9 }}
                    onClick={handleClose}
                    disabled={isLoading}
                    className="p-2 hover:bg-white/50 dark:hover:bg-[var(--charcoal-moss)]/50 rounded-lg transition-colors disabled:opacity-50"
                  >
                    <X
                      size={20}
                      className="text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
                    />
                  </motion.button>
                </div>
              </div>

              {/* Form */}
              <form onSubmit={handleSubmit} className="p-6 space-y-4">
                {/* Wishlist Name Input */}
                <div>
                  <label className="block text-sm font-semibold text-foreground mb-3">
                    Wishlist Name
                  </label>
                  <input
                    type="text"
                    value={listName}
                    onChange={(e) => setListName(e.target.value)}
                    placeholder="e.g., European Summer, Ski Resorts"
                    maxLength={50}
                    disabled={isLoading}
                    autoFocus
                    className="w-full px-4 py-3 rounded-lg border-2 border-border/20 bg-background text-foreground placeholder:text-muted focus:outline-none focus:ring-2 focus:ring-accent/50 focus:border-accent transition-all disabled:opacity-50 disabled:bg-muted/50"
                  />
                  <p className="text-xs text-muted mt-1">
                    {listName.length}/50 characters
                  </p>
                </div>

                {/* Error Message */}
                <AnimatePresence>
                  {error && (
                    <motion.div
                      initial={{ opacity: 0, y: -10 }}
                      animate={{ opacity: 1, y: 0 }}
                      exit={{ opacity: 0, y: -10 }}
                      className="p-3 rounded-lg bg-red-50 border-l-4 border-red-500"
                    >
                      <p className="text-red-700 text-sm font-medium">
                        {error}
                      </p>
                    </motion.div>
                  )}
                </AnimatePresence>

                {/* Action Buttons */}
                <div className="flex gap-3 pt-2">
                  <motion.button
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.98 }}
                    type="button"
                    onClick={handleClose}
                    disabled={isLoading}
                    className="flex-1 px-4 py-3 rounded-lg border-2 border-border/20 text-foreground font-semibold hover:bg-accent/5 transition-colors disabled:opacity-50"
                  >
                    Cancel
                  </motion.button>
                  <motion.button
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.98 }}
                    type="submit"
                    disabled={isLoading || !listName.trim()}
                    className="flex-1 px-4 py-3 rounded-lg bg-gradient-to-r from-accent to-accent text-foreground font-semibold hover:shadow-lg hover:shadow-accent/30 disabled:opacity-50 disabled:hover:shadow-none transition-all flex items-center justify-center gap-2"
                  >
                    <Plus size={18} />
                    {isLoading ? "Creating..." : "Create"}
                  </motion.button>
                </div>
              </form>
            </div>
          </motion.div>
        </>
      )}
    </AnimatePresence>
  );
}
