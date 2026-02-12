import { motion, AnimatePresence } from "motion/react";
import { X, Star } from "lucide-react";

export function ReviewsModal({ isOpen, onClose, reviews, averageRating }) {
  if (!isOpen) return null;

  const sortedReviews = [...reviews].sort(
    (a, b) => (b.rating || 0) - (a.rating || 0),
  );

  return (
    <AnimatePresence>
      {isOpen && (
        <motion.div
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          exit={{ opacity: 0 }}
          onClick={onClose}
          className="fixed inset-0 bg-black/50 z-50 flex items-center justify-center p-4"
        >
          <motion.div
            initial={{ scale: 0.95, opacity: 0 }}
            animate={{ scale: 1, opacity: 1 }}
            exit={{ scale: 0.95, opacity: 0 }}
            onClick={(e) => e.stopPropagation()}
            className="bg-background rounded-3xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-border"
          >
            {/* Header */}
            <div className="sticky top-0 bg-background border-b border-border px-6 md:px-8 py-6 flex items-center justify-between">
              <div>
                <h2 className="text-2xl md:text-3xl font-serif text-foreground">
                  All Guest Reviews
                </h2>
                <p className="text-sm text-muted-foreground mt-1">
                  {reviews.length} review{reviews.length > 1 ? "s" : ""} from
                  verified guests
                </p>
              </div>
              <button
                onClick={onClose}
                className="text-muted-foreground hover:text-foreground transition-colors"
              >
                <X className="w-6 h-6" />
              </button>
            </div>

            {/* Overall Rating Summary */}
            <div className="px-6 md:px-8 py-6 bg-secondary border-b border-border">
              <div className="flex items-center gap-6">
                <div className="text-center">
                  <div className="text-4xl font-serif text-foreground mb-2">
                    {averageRating.toFixed(1)}
                  </div>
                  <div className="flex gap-1 justify-center mb-2">
                    {[...Array(5)].map((_, i) => (
                      <Star
                        key={i}
                        className={`w-5 h-5 ${
                          i < Math.round(averageRating)
                            ? "fill-accent text-accent"
                            : "text-border"
                        }`}
                      />
                    ))}
                  </div>
                  <p className="text-xs text-muted-foreground font-medium">
                    Average Rating
                  </p>
                </div>
                <div className="flex-1">
                  <p className="text-foreground/90 text-sm leading-relaxed">
                    Based on {reviews.length} verified guest review
                    {reviews.length > 1 ? "s" : ""} from recent stays at this
                    property
                  </p>
                </div>
              </div>
            </div>

            {/* Reviews List */}
            <div className="p-6 md:p-8 space-y-6">
              {sortedReviews.map((review, idx) => (
                <motion.div
                  key={idx}
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: idx * 0.05 }}
                  className="p-6 bg-secondary rounded-xl border border-border hover:border-accent/50 transition-all"
                >
                  <div className="flex items-start justify-between mb-4">
                    <div className="flex items-center gap-3 flex-1">
                      <img
                        src={`https://api.dicebear.com/7.x/avataaars/svg?seed=${review.guest_name}`}
                        alt={review.guest_name}
                        className="w-12 h-12 rounded-full flex-shrink-0"
                      />
                      <div>
                        <p className="font-medium text-foreground">
                          {review.guest_name}
                        </p>
                        <p className="text-xs text-muted-foreground">
                          {new Date(review.created_at).toLocaleDateString(
                            "en-US",
                            {
                              year: "numeric",
                              month: "long",
                              day: "numeric",
                            },
                          )}
                        </p>
                      </div>
                    </div>
                    <div className="flex gap-1 flex-shrink-0">
                      {[...Array(5)].map((_, i) => (
                        <Star
                          key={i}
                          className={`w-4 h-4 ${
                            i < (review.rating || 0)
                              ? "fill-accent text-accent"
                              : "text-border"
                          }`}
                        />
                      ))}
                    </div>
                  </div>
                  <p className="text-foreground/90 leading-relaxed">
                    {review.comment}
                  </p>
                </motion.div>
              ))}
            </div>

            {/* Footer */}
            <div className="sticky bottom-0 bg-background/95 border-t border-border px-6 md:px-8 py-4 flex justify-end">
              <button
                onClick={onClose}
                className="px-6 py-2 bg-accent text-accent-foreground rounded-lg hover:opacity-90 transition-opacity font-medium"
              >
                Close
              </button>
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
