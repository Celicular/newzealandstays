import { motion } from "motion/react";
import { Bed, Bath } from "lucide-react";

export function PropertyRooms({ propertyData }) {
  if (!propertyData.bedrooms && !propertyData.bathrooms) {
    return null;
  }

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Rooms & Facilities
      </h2>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {/* Bedrooms */}
        {propertyData.bedrooms > 0 && (
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            className="bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 rounded-2xl p-8"
          >
            <div className="flex items-center gap-3 mb-4">
              <Bed className="w-8 h-8 text-accent" />
              <h3 className="text-2xl font-serif text-foreground">Bedrooms</h3>
            </div>
            <p className="text-4xl font-bold text-foreground mb-2">
              {propertyData.bedrooms}
            </p>
            <p className="text-muted-foreground text-sm">
              {propertyData.bedrooms === 1
                ? "1 bedroom"
                : `${propertyData.bedrooms} bedrooms`}{" "}
              available in this property
            </p>
          </motion.div>
        )}

        {/* Bathrooms */}
        {propertyData.bathrooms > 0 && (
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: 0.1 }}
            className="bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 rounded-2xl p-8"
          >
            <div className="flex items-center gap-3 mb-4">
              <Bath className="w-8 h-8 text-accent" />
              <h3 className="text-2xl font-serif text-foreground">Bathrooms</h3>
            </div>
            <p className="text-4xl font-bold text-foreground mb-2">
              {propertyData.bathrooms}
            </p>
            <p className="text-muted-foreground text-sm">
              {propertyData.bathrooms === 1
                ? "1 bathroom"
                : `${propertyData.bathrooms} bathrooms`}{" "}
              available in this property
            </p>
          </motion.div>
        )}
      </div>
    </motion.section>
  );
}
