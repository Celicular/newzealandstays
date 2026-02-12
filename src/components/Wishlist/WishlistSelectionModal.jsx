/**
 * WishlistSelectionModal
 * Modal displayed when user clicks heart icon to save a property
 * Allows selecting existing wishlist or creating new one
 * Design: Clean list interface with action buttons
 */

import { useState } from "react";
import { motion, AnimatePresence } from "framer-motion";
import { X, Plus, Heart } from "lucide-react";
import { useWishlist } from "@/context/WishlistContext";
import { CreateWishlistModal } from "./CreateWishlistModal";

export function WishlistSelectionModal({
  isOpen,
  onClose,
  onSelect,
  propertyId,
}) {
  const [showCreateModal, setShowCreateModal] = useState(false);
  const { wishlists, isLoading } = useWishlist();

  const handleSelectWishlist = (wishlistId) => {
    onSelect(wishlistId, propertyId);
    onClose();
  };

  const handleCreateSuccess = (newListId) => {
    setShowCreateModal(false);
    // Auto-select the newly created wishlist
    if (newListId) {
      handleSelectWishlist(newListId);
    }
  };

  if (!isOpen) return null;

  return (
    <>
      <AnimatePresence>
        {isOpen && (
          <>
            {/* Backdrop */}
            <motion.div
              initial={{ opacity: 0 }}
              animate={{ opacity: 1 }}
              exit={{ opacity: 0 }}
              onClick={onClose}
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
              <div className="w-full max-w-md !bg-background rounded-[1.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
                {/* Header with Gradient */}
                <div className="relative py-6 px-6 bg-gradient-to-r from-background to-background">
                  <div className="flex items-center justify-between">
                    <div className="flex items-center gap-3">
                      <div className="p-2 rounded-full bg-red-100 dark:bg-red-900/30">
                        <Heart
                          size={20}
                          className="text-red-500 fill-red-500"
                        />
                      </div>
                      <div>
                        <h2
                          className="text-xl font-bold text-foreground"
                          style={{ fontFamily: "var(--font-serif)" }}
                        >
                          Save Property
                        </h2>
                        <p className="text-xs text-muted">
                          Choose a wishlist
                        </p>
                      </div>
                    </div>
                    <motion.button
                      whileHover={{ rotate: 90 }}
                      whileTap={{ scale: 0.9 }}
                      onClick={onClose}
                      className="p-2 hover:bg-muted/30 rounded-lg transition-colors"
                    >
                      <X
                        size={20}
                        className="text-foreground"
                      />
                    </motion.button>
                  </div>
                </div>

                {/* Content - Scrollable */}
                <div className="flex-1 overflow-y-auto p-6">
                  {/* Loading State */}
                  {isLoading ? (
                    <div className="flex items-center justify-center py-12">
                      <motion.div
                        animate={{ rotate: 360 }}
                        transition={{
                          duration: 2,
                          repeat: Infinity,
                          ease: "linear",
                        }}
                        className="rounded-full h-10 w-10 border-3 border-accent/30 border-t-accent"
                      />
                    </div>
                  ) : wishlists.length === 0 ? (
                    /* Empty State */
                    <motion.div
                      initial={{ opacity: 0, y: 10 }}
                      animate={{ opacity: 1, y: 0 }}
                      className="text-center py-12"
                    >
                      <div className="mb-4 flex justify-center">
                        <div className="p-3 rounded-full bg-[var(--alpine-mist)]/20">
                          <Heart
                            size={32}
                            className="text-[var(--soft-stone)] dark:text-[var(--glacier-blue)]"
                          />
                        </div>
                      </div>
                      <p className="text-[var(--soft-stone)] dark:text-[var(--glacier-blue)] mb-4 font-medium">
                        No wishlists yet
                      </p>
                      <p className="text-sm text-[var(--soft-stone)] dark:text-[var(--glacier-blue)]/70 mb-6">
                        Create your first wishlist to start saving properties
                      </p>
                      <motion.button
                        whileHover={{ scale: 1.05 }}
                        whileTap={{ scale: 0.95 }}
                        onClick={() => setShowCreateModal(true)}
                        className="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gradient-to-r from-[var(--muted-gold)] to-[var(--warm-sand)] text-[var(--deep-forest)] font-semibold hover:shadow-lg hover:shadow-[var(--muted-gold)]/30 transition-all"
                      >
                        <Plus size={18} />
                        Create First List
                      </motion.button>
                    </motion.div>
                  ) : (
                    /* Wishlist List */
                    <div className="space-y-2">
                      <AnimatePresence>
                        {wishlists.map((list, index) => (
                          <motion.button
                            key={list.id}
                            initial={{ opacity: 0, x: -20 }}
                            animate={{ opacity: 1, x: 0 }}
                            exit={{ opacity: 0, x: -20 }}
                            transition={{ delay: index * 0.05 }}
                            onClick={() => handleSelectWishlist(list.id)}
                            className="w-full p-4 rounded-lg border-2 border-border/20 hover:border-accent hover:bg-accent/10 text-left transition-all group"
                          >
                            <div className="flex items-center justify-between">
                              <div className="flex-1">
                                <h3 className="font-semibold text-foreground group-hover:text-accent transition-colors">
                                  {list.list_name}
                                </h3>
                                <p className="text-xs text-muted mt-1">
                                  {list.properties?.length || 0}{" "}
                                  {(list.properties?.length || 0) === 1
                                    ? "property"
                                    : "properties"}
                                </p>
                              </div>
                              <motion.div
                                className="text-accent opacity-0 group-hover:opacity-100 transition-opacity"
                                animate={{ x: [0, 4, 0] }}
                                transition={{ duration: 2, repeat: Infinity }}
                              >
                                →
                              </motion.div>
                            </div>
                          </motion.button>
                        ))}
                      </AnimatePresence>
                    </div>
                  )}
                </div>

                {/* Footer - Create Button (Always Visible) */}
                <div className="border-t border-border/20 p-6 pt-4 flex-shrink-0">
                  <motion.button
                    whileHover={{ scale: 1.02 }}
                    whileTap={{ scale: 0.98 }}
                    onClick={() => setShowCreateModal(true)}
                    className="w-full py-3 rounded-lg border-2 border-dashed border-accent text-accent font-semibold hover:bg-accent/10 hover:border-accent transition-colors flex items-center justify-center gap-2"
                  >
                    <Plus size={18} />
                    Create New List
                  </motion.button>
                </div>
              </div>
            </motion.div>
          </>
        )}
      </AnimatePresence>

      {/* Create Wishlist Modal */}
      <CreateWishlistModal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
        onSuccess={handleCreateSuccess}
      />
    </>
  );
}
