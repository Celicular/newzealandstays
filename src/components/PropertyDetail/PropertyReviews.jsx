import { motion } from "motion/react";
import { Star, MessageCircle } from "lucide-react";

export function PropertyReviews({ reviews, onViewAll }) {
  if (!reviews || reviews.length === 0) {
    return (
      <motion.section
        initial={{ opacity: 0, y: 20 }}
        whileInView={{ opacity: 1, y: 0 }}
        viewport={{ once: true }}
        className="py-8 md:py-12 border-t border-border"
      >
        <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
          Guest Reviews
        </h2>
        <div className="text-center py-12">
          <MessageCircle className="w-12 h-12 text-muted-foreground mx-auto mb-4" />
          <p className="text-muted-foreground text-lg">
            No reviews yet. Be the first to review this property!
          </p>
        </div>
      </motion.section>
    );
  }

  const averageRating =
    reviews.reduce((sum, r) => sum + (r.rating || 0), 0) / reviews.length;
  const roundedRating = Math.round(averageRating);

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      id="reviews"
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Guest Reviews
      </h2>

      {/* Rating Summary */}
      <motion.div
        initial={{ opacity: 0, scale: 0.95 }}
        whileInView={{ opacity: 1, scale: 1 }}
        viewport={{ once: true }}
        className="bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 rounded-2xl p-8 mb-8 border border-border/50"
      >
        <div className="flex flex-col md:flex-row items-start md:items-center gap-8">
          <div className="text-center flex-1">
            <p className="text-6xl font-serif font-bold text-foreground mb-3">
              {Math.ceil(averageRating * 10) / 10}
            </p>
            <div className="flex gap-1 justify-center mb-2">
              {[...Array(5)].map((_, i) => (
                <Star
                  key={i}
                  className={`w-5 h-5 ${
                    i < roundedRating
                      ? "fill-accent text-accent"
                      : "text-border dark:text-border"
                  }`}
                />
              ))}
            </div>
            <p className="text-muted-foreground text-sm">
              Based on {reviews.length} review{reviews.length !== 1 ? "s" : ""}
            </p>
          </div>
        </div>
      </motion.div>

      {/* Reviews List */}
      <div className="space-y-4">
        {reviews.slice(0, 3).map((review, idx) => (
          <motion.div
            key={idx}
            initial={{ opacity: 0, x: -20 }}
            whileInView={{ opacity: 1, x: 0 }}
            viewport={{ once: true }}
            transition={{ delay: idx * 0.1 }}
            className="bg-secondary/30 dark:bg-secondary/20 rounded-lg border border-border/50 p-6"
          >
            <div className="flex items-start justify-between mb-3">
              <div>
                <p className="font-medium text-foreground">
                  {review.guest_name || "Guest"}
                </p>
                <div className="flex gap-1 mt-1">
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
              <p className="text-xs text-muted-foreground">
                {review.created_at?.split(" ")[0] || "Recently"}
              </p>
            </div>
            <p className="text-foreground/80 text-sm">
              {review.comment || review.review_text || ""}
            </p>
          </motion.div>
        ))}
      </div>

      {reviews.length > 3 && (
        <motion.button
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          onClick={onViewAll}
          className="mt-6 px-6 py-3 bg-accent/10 hover:bg-accent/20 text-accent rounded-lg transition-colors font-medium text-sm cursor-pointer"
        >
          View All {reviews.length} Reviews
        </motion.button>
      )}
    </motion.section>
  );
}
