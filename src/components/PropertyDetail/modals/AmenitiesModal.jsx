import { motion, AnimatePresence } from "motion/react";
import { useState } from "react";
import { X, ChevronDown } from "lucide-react";
import { FontAwesomeIcon } from "@fortawesome/react-fontawesome";
import * as Icons from "@fortawesome/free-solid-svg-icons";

export function AmenitiesModal({
  isOpen,
  onClose,
  amenities,
  customAmenities,
}) {
  const [showAllCustom, setShowAllCustom] = useState(false);

  if (!amenities || amenities.length === 0) return null;

  const getIcon = (iconName) => {
    if (!iconName || typeof iconName !== "string") return Icons.faCheck;
    let cleanName = iconName
      .replace(/^(fas|far|fal|fad)\s+/, "")
      .replace(/^fa-/, "")
      .trim();
    if (!cleanName) return Icons.faCheck;
    const camelCase = cleanName
      .split("-")
      .map((word, idx) =>
        idx === 0 ? word : word.charAt(0).toUpperCase() + word.slice(1),
      )
      .join("");
    const iconKey = `fa${camelCase.charAt(0).toUpperCase() + camelCase.slice(1)}`;
    return Icons[iconKey] || Icons[`fa${camelCase}`] || Icons.faCheck;
  };

  // Categorize amenities
  const amenityToCategory = {
    "Wi-Fi": "Connectivity",
    "High-Speed Internet": "Connectivity",
    "Work Desk": "Connectivity",
    "Swimming Pool": "Recreation",
    "Hot Tub": "Recreation",
    Gym: "Recreation",
    "Yoga Mat": "Recreation",
    "Air Conditioning": "Climate Control",
    Heating: "Climate Control",
    Fireplace: "Climate Control",
    Kitchen: "Kitchen & Dining",
    Refrigerator: "Kitchen & Dining",
    Microwave: "Kitchen & Dining",
    Dishwasher: "Kitchen & Dining",
    Oven: "Kitchen & Dining",
    Stove: "Kitchen & Dining",
    Toaster: "Kitchen & Dining",
    "Coffee Maker": "Kitchen & Dining",
    TV: "Entertainment",
    "Streaming Services": "Entertainment",
    Books: "Entertainment",
    "Board Games": "Entertainment",
    Washer: "Utilities",
    Dryer: "Utilities",
    Parking: "Access & Parking",
    Elevator: "Access & Parking",
    "First Aid Kit": "Safety",
    "Fire Extinguisher": "Safety",
    "Smoke Detector": "Safety",
  };

  const categoryIcons = {
    Connectivity: "fas fa-wifi",
    Recreation: "fas fa-person-swimming",
    "Climate Control": "fas fa-temperature-high",
    "Kitchen & Dining": "fas fa-kitchen-set",
    Entertainment: "fas fa-tv",
    Utilities: "fas fa-washing-machine",
    "Access & Parking": "fas fa-car",
    Safety: "fas fa-shield",
  };

  const grouped = {};
  amenities.forEach((amenity) => {
    const amenityName = typeof amenity === "string" ? amenity : amenity.name;
    const category = amenityToCategory[amenityName] || "Other";
    if (!grouped[category]) {
      grouped[category] = [];
    }
    grouped[category].push(amenity);
  });

  const sortedCategories = Object.keys(grouped).sort();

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
            className="bg-background dark:bg-background-dark rounded-3xl w-full max-w-3xl max-h-[85vh] overflow-y-auto shadow-2xl border border-border"
          >
            {/* Header */}
            <div className="sticky top-0 bg-background border-b border-border p-6 flex justify-between items-center z-10">
              <h2 className="text-2xl font-serif text-foreground">
                All Amenities ({amenities.length})
              </h2>
              <button
                onClick={onClose}
                className="p-2 hover:bg-secondary rounded-lg transition-colors cursor-pointer"
              >
                <X className="w-6 h-6 text-foreground" />
              </button>
            </div>

            {/* Content */}
            <div className="p-6 space-y-6">
              {/* Custom Amenities Section */}
              {customAmenities && customAmenities.length > 0 && (
                <motion.div
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  className="pb-6 border-b border-border"
                >
                  <h3 className="text-sm font-semibold text-foreground uppercase tracking-wide mb-4">
                    Custom Amenities
                  </h3>
                  <div className="flex flex-wrap gap-2">
                    {(showAllCustom
                      ? customAmenities
                      : customAmenities.slice(0, 8)
                    ).map((amenity, idx) => (
                      <motion.span
                        key={idx}
                        initial={{ opacity: 0, scale: 0.95 }}
                        animate={{ opacity: 1, scale: 1 }}
                        transition={{ delay: idx * 0.02 }}
                        className="inline-flex items-center gap-2 px-3 py-1.5 bg-secondary rounded-full text-sm text-foreground font-medium border border-border/50"
                      >
                        <span className="text-accent">✓</span>
                        {amenity}
                      </motion.span>
                    ))}
                  </div>
                  {customAmenities.length > 8 && (
                    <button
                      onClick={() => setShowAllCustom(!showAllCustom)}
                      className="mt-3 text-sm font-medium text-accent hover:text-accent/80 flex items-center gap-2 transition-colors"
                    >
                      {showAllCustom
                        ? "Show Less"
                        : `Show More (+${customAmenities.length - 8})`}
                      <ChevronDown
                        className={`w-4 h-4 transition-transform ${
                          showAllCustom ? "rotate-180" : ""
                        }`}
                      />
                    </button>
                  )}
                </motion.div>
              )}

              {/* Amenities by Category */}
              {sortedCategories.map((category, groupIdx) => (
                <motion.div
                  key={category}
                  initial={{ opacity: 0, y: 10 }}
                  animate={{ opacity: 1, y: 0 }}
                  transition={{ delay: groupIdx * 0.1 }}
                  className="pb-6 border-b border-border last:pb-0 last:border-b-0"
                >
                  <div className="flex items-center gap-3 mb-4">
                    <FontAwesomeIcon
                      icon={getIcon(categoryIcons[category])}
                      className="w-5 h-5 text-accent"
                    />
                    <h3 className="text-sm font-semibold text-foreground uppercase tracking-wide">
                      {category}
                    </h3>
                  </div>

                  <div className="grid grid-cols-2 md:grid-cols-3 gap-3">
                    {grouped[category].map((amenity, idx) => (
                      <motion.div
                        key={idx}
                        initial={{ opacity: 0, scale: 0.95 }}
                        animate={{ opacity: 1, scale: 1 }}
                        transition={{ delay: groupIdx * 0.1 + idx * 0.02 }}
                        className="flex items-center gap-2 p-3 bg-secondary rounded-lg hover:bg-secondary/80 transition-colors cursor-pointer"
                      >
                        <FontAwesomeIcon
                          icon={getIcon(amenity?.icon || `fas fa-check`)}
                          className="w-4 h-4 text-accent flex-shrink-0"
                        />
                        <span className="text-sm text-foreground font-medium">
                          {typeof amenity === "string"
                            ? amenity
                            : amenity?.name}
                        </span>
                      </motion.div>
                    ))}
                  </div>
                </motion.div>
              ))}
            </div>
          </motion.div>
        </motion.div>
      )}
    </AnimatePresence>
  );
}
