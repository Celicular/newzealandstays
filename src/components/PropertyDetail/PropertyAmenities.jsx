import { motion } from "motion/react";
import { ChevronRight } from "lucide-react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import * as Icons from "@fortawesome/free-solid-svg-icons";

export function PropertyAmenities({ amenities, onViewAll }) {
  if (!amenities || amenities.length === 0) return null;

  // Convert Font Awesome icon names to actual icons
  const getIcon = (iconName) => {
    if (!iconName || typeof iconName !== "string") return Icons.faCheck;

    // Remove "fas ", "far ", "fal ", "fad " prefix and "fa-" prefix
    let cleanName = iconName
      .replace(/^(fas|far|fal|fad)\s+/, "")
      .replace(/^fa-/, "")
      .trim();

    // Convert kebab-case to camelCase
    const camelCase = cleanName
      .split("-")
      .map((word, idx) =>
        idx === 0 ? word : word.charAt(0).toUpperCase() + word.slice(1),
      )
      .join("");

    // Try to find the icon in Font Awesome icons
    const iconKey = `fa${camelCase.charAt(0).toUpperCase() + camelCase.slice(1)}`;
    return Icons[iconKey] || Icons[`fa${camelCase}`] || Icons.faCheck;
  };

  const displayAmenities = amenities.slice(0, 9);

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      id="amenities"
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Amenities
      </h2>

      <div className="grid grid-cols-2 md:grid-cols-3 gap-4">
        {displayAmenities.map((amenity, idx) => (
          <motion.div
            key={idx}
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: idx * 0.05 }}
            className="flex items-center gap-3 p-4 bg-secondary dark:bg-secondary/50 rounded-xl hover:bg-secondary/80 dark:hover:bg-secondary/60 transition-colors"
          >
            <div className="flex-shrink-0">
              <FontAwesomeIcon
                icon={getIcon(amenity?.icon || amenity)}
                className="w-5 h-5 text-accent"
              />
            </div>
            <span className="text-sm md:text-base text-foreground font-medium">
              {typeof amenity === "string" ? amenity : amenity?.name}
            </span>
          </motion.div>
        ))}
      </div>

      {amenities.length > 9 && (
        <motion.button
          initial={{ opacity: 0, y: 10 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          onClick={onViewAll}
          className="mt-6 inline-flex items-center gap-2 px-6 py-3 bg-accent text-accent-foreground rounded-lg hover:opacity-90 transition-opacity font-medium"
        >
          View All {amenities.length} Amenities
          <ChevronRight className="w-4 h-4" />
        </motion.button>
      )}
    </motion.section>
  );
}
