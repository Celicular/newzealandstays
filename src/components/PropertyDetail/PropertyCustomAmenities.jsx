import { motion } from "motion/react";
import { Star } from "lucide-react";

export function PropertyCustomAmenities({ amenities }) {
  if (!amenities || amenities.length === 0) return null;

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Special Amenities
      </h2>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        {amenities.map((amenity, idx) => (
          <motion.div
            key={idx}
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: idx * 0.05 }}
            className="flex items-start gap-3 p-4 bg-secondary dark:bg-secondary/50 rounded-xl border border-border/50"
          >
            <Star className="w-5 h-5 text-accent mt-0.5 flex-shrink-0" />
            <span className="text-sm md:text-base text-foreground">
              {amenity}
            </span>
          </motion.div>
        ))}
      </div>
    </motion.section>
  );
}
