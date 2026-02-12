import { useState, useEffect } from "react";
import { X, Sliders, ChevronDown } from "lucide-react";
import { useAmenities } from "../../context/AmenitiesContext";

export function FilterModal({ isOpen, onClose, onApply }) {
  const [filters, setFilters] = useState({
    price_min: 0,
    price_max: 10000,
    bedrooms_min: 0,
    bathrooms_min: 0,
    distance: 1000,
    property_types: [],
    amenities: [],
    rating_min: 0,
    filter_availability: false,
    check_in_date: "",
    check_out_date: "",
  });

  const [amenitiesOptions, setAmenitiesOptions] = useState([]);
  const [showAllAmenities, setShowAllAmenities] = useState(false);
  const [amenitiesSearch, setAmenitiesSearch] = useState("");
  const { amenities } = useAmenities();

  // Update local state with amenities from context
  useEffect(() => {
    if (amenities && amenities.length > 0) {
      setAmenitiesOptions(amenities);
    }
  }, [amenities]);

  const propertyTypes = [
    "House",
    "Villa",
    "Apartment",
    "Condo",
    "Cottage",
    "Townhouse",
  ];

  // Load filters from localStorage on mount
  useEffect(() => {
    const savedFilters = JSON.parse(localStorage.getItem("appliedFilters"));
    if (savedFilters) {
      setFilters(savedFilters);
    }
  }, [isOpen]);

  const handleApply = () => {
    localStorage.setItem("appliedFilters", JSON.stringify(filters));
    onApply(filters);
    onClose();
  };

  const handleReset = () => {
    const defaultFilters = {
      price_min: 0,
      price_max: 10000,
      bedrooms_min: 0,
      bathrooms_min: 0,
      distance: 1000,
      property_types: [],
      amenities: [],
      rating_min: 0,
      filter_availability: false,
      check_in_date: "",
      check_out_date: "",
    };
    setFilters(defaultFilters);
    localStorage.setItem("appliedFilters", JSON.stringify(defaultFilters));
  };

  if (!isOpen) return null;

  return (
    <div className="fixed inset-0 bg-black/50 dark:bg-black/70 z-50 flex items-end md:items-center justify-center">
      <div className="rounded-t-3xl md:rounded-3xl max-h-[90vh] overflow-y-auto shadow-2xl" style={{ backgroundColor: "var(--alpine-mist)" }}>
        <style>{`
          .dark { --bg: var(--charcoal-moss); }
        `}</style>
        <div className="hidden dark:block" style={{ position: "absolute", inset: 0, backgroundColor: "var(--charcoal-moss)", borderRadius: "1.5rem", zIndex: -1 }}></div>
        {/* Header */}
        <div className="sticky top-0 p-6 border-b flex items-center justify-between z-10" style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)" }}>
          <div className="flex items-center gap-2">
            <Sliders className="w-6 h-6" style={{ color: "var(--muted-gold)" }} />
            <h2 className="text-2xl font-serif" style={{ color: "var(--deep-forest)" }}>
              Filter Properties
            </h2>
          </div>
          <button
            onClick={onClose}
            className="p-2 rounded-full transition-colors"
            style={{ color: "var(--deep-forest)" }}
            onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
            onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "transparent"; }}
          >
            <X className="w-6 h-6" />
          </button>
        </div>

        {/* Content */}
        <div className="p-6 space-y-6" style={{ backgroundColor: "var(--alpine-mist)" }}>
          {/* Price Range */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Price Range
            </h3>
            <div className="grid grid-cols-2 gap-4">
              <div className="bg-slate-50 dark:bg-slate-700/50 p-4 rounded-xl">
                <label className="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-2">
                  Min
                </label>
                <input
                  type="number"
                  min="0"
                  max="10000"
                  value={filters.price_min}
                  onChange={(e) =>
                    setFilters((prev) => ({
                      ...prev,
                      price_min: parseInt(e.target.value) || 0,
                    }))
                  }
                  className="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:border-transparent"
                  style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)", color: "var(--deep-forest)", "--tw-ring-color": "var(--muted-gold)" }}
                />
              </div>
              <div className="bg-slate-50 dark:bg-slate-700/50 p-4 rounded-xl">
                <label className="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-2">
                  Max
                </label>
                <input
                  type="number"
                  min="0"
                  max="10000"
                  value={filters.price_max}
                  onChange={(e) =>
                    setFilters((prev) => ({
                      ...prev,
                      price_max: parseInt(e.target.value) || 10000,
                    }))
                  }
                  className="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:border-transparent"
                  style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)", color: "var(--deep-forest)", "--tw-ring-color": "var(--muted-gold)" }}
                />
              </div>
            </div>
          </div>

          {/* Distance */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Distance
            </h3>
            <div className="p-4 rounded-xl" style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)", borderWidth: "1px" }}>
              <label className="text-xs font-medium block mb-3" style={{ color: "var(--deep-forest)" }}>
                Up to {filters.distance} miles
              </label>
              <input
                type="range"
                min="100"
                max="1000"
                step="100"
                value={filters.distance}
                onChange={(e) =>
                  setFilters((prev) => ({
                    ...prev,
                    distance: parseInt(e.target.value),
                  }))
                }
                className="w-full h-2 rounded-lg appearance-none cursor-pointer"
                style={{
                  backgroundColor: "var(--soft-stone)",
                  accentColor: "var(--muted-gold)",
                }}
              />
              <div className="flex justify-between text-xs mt-2" style={{ color: "var(--soft-stone)" }}>
                <span>100 mi</span>
                <span>10,000 mi</span>
              </div>
            </div>
          </div>

          {/* Bedrooms & Bathrooms */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Capacity
            </h3>
            <div className="grid grid-cols-2 gap-4">
              <div className="bg-slate-50 dark:bg-slate-700/50 p-4 rounded-xl">
                <label className="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-2">
                  Min Bedrooms
                </label>
                <div className="flex gap-2">
                  {[0, 1, 2, 3, 4].map((num) => (
                    <button
                      key={num}
                      onClick={() =>
                        setFilters((prev) => ({
                          ...prev,
                          bedrooms_min: num,
                        }))
                      }
                      className="flex-1 py-2 rounded-lg font-medium text-sm transition-all"
                      style={{
                        backgroundColor: filters.bedrooms_min === num ? "var(--muted-gold)" : "var(--alpine-mist)",
                        color: filters.bedrooms_min === num ? "var(--deep-forest)" : "var(--deep-forest)",
                        borderColor: filters.bedrooms_min === num ? "var(--muted-gold)" : "var(--soft-stone)",
                        borderWidth: "1px",
                      }}
                    >
                      {num}
                    </button>
                  ))}
                </div>
              </div>
              <div className="bg-slate-50 dark:bg-slate-700/50 p-4 rounded-xl">
                <label className="text-xs font-medium text-slate-600 dark:text-slate-300 block mb-2">
                  Min Bathrooms
                </label>
                <div className="flex gap-2">
                  {[0, 1, 2, 3].map((num) => (
                    <button
                      key={num}
                      onClick={() =>
                        setFilters((prev) => ({
                          ...prev,
                          bathrooms_min: num,
                        }))
                      }
                      className="flex-1 py-2 rounded-lg font-medium text-sm transition-all"
                      style={{
                        backgroundColor: filters.bathrooms_min === num ? "var(--muted-gold)" : "var(--alpine-mist)",
                        color: filters.bathrooms_min === num ? "var(--deep-forest)" : "var(--deep-forest)",
                        borderColor: filters.bathrooms_min === num ? "var(--muted-gold)" : "var(--soft-stone)",
                        borderWidth: "1px",
                      }}
                    >
                      {num}
                    </button>
                  ))}
                </div>
              </div>
            </div>
          </div>

          {/* Property Types */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Property Type
            </h3>
            <div className="grid grid-cols-2 gap-3">
              {propertyTypes.map((type) => (
                <button
                  key={type}
                  onClick={() =>
                    setFilters((prev) => ({
                      ...prev,
                      property_types: prev.property_types.includes(type)
                        ? prev.property_types.filter((t) => t !== type)
                        : [...prev.property_types, type],
                    }))
                  }
                  className="p-3 rounded-lg font-medium text-sm transition-all"
                  style={{
                    backgroundColor: filters.property_types.includes(type) ? "var(--muted-gold)" : "var(--alpine-mist)",
                    color: filters.property_types.includes(type) ? "var(--deep-forest)" : "var(--deep-forest)",
                    borderColor: filters.property_types.includes(type) ? "var(--muted-gold)" : "var(--soft-stone)",
                    borderWidth: "1px",
                  }}
                >
                  {type}
                </button>
              ))}
            </div>
          </div>

          {/* Amenities - Show 8 max */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Amenities
            </h3>
            <div className="grid grid-cols-2 gap-3 mb-3">
              {amenitiesOptions.slice(0, 8).map((amenity) => (
                <button
                  key={amenity.id}
                  onClick={() =>
                    setFilters((prev) => ({
                      ...prev,
                      amenities: prev.amenities.includes(amenity.id)
                        ? prev.amenities.filter((id) => id !== amenity.id)
                        : [...prev.amenities, amenity.id],
                    }))
                  }
                  className="p-3 rounded-lg font-medium text-sm transition-all line-clamp-2"
                  style={{
                    backgroundColor: filters.amenities.includes(amenity.id) ? "var(--muted-gold)" : "var(--alpine-mist)",
                    color: filters.amenities.includes(amenity.id) ? "var(--deep-forest)" : "var(--deep-forest)",
                    borderColor: filters.amenities.includes(amenity.id) ? "var(--muted-gold)" : "var(--soft-stone)",
                    borderWidth: "1px",
                  }}
                >
                  {amenity.name}
                </button>
              ))}
            </div>
            {amenitiesOptions.length > 8 && (
              <button
                onClick={() => setShowAllAmenities(true)}
                className="w-full py-2 font-medium text-sm hover:opacity-80 transition-colors flex items-center justify-center gap-2"
                style={{ color: "var(--muted-gold)" }}
              >
                <span>View all amenities</span>
                <ChevronDown className="w-4 h-4" />
              </button>
            )}
          </div>

          {/* Rating */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Minimum Rating
            </h3>
            <div className="flex gap-2">
              {[0, 1, 2, 3, 4, 5].map((rating) => (
                <button
                  key={rating}
                  onClick={() =>
                    setFilters((prev) => ({
                      ...prev,
                      rating_min: rating,
                    }))
                  }
                  className="px-4 py-2 rounded-lg font-semibold text-sm transition-all"
                  style={{
                    backgroundColor: filters.rating_min === rating ? "var(--muted-gold)" : "var(--alpine-mist)",
                    color: filters.rating_min === rating ? "var(--deep-forest)" : "var(--deep-forest)",
                    borderColor: filters.rating_min === rating ? "var(--muted-gold)" : "var(--soft-stone)",
                    borderWidth: "1px",
                  }}
                >
                  {rating > 0 ? `${rating}+` : "Any"}
                </button>
              ))}
            </div>
          </div>

          {/* Availability */}
          <div>
            <h3 className="text-sm font-semibold uppercase tracking-wide mb-4" style={{ color: "var(--soft-stone)" }}>
              Availability
            </h3>
            <label className="flex items-center gap-3 p-3 rounded-xl cursor-pointer transition-colors" style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)", borderWidth: "1px" }}>
              <input
                type="checkbox"
                checked={filters.filter_availability}
                onChange={(e) =>
                  setFilters((prev) => ({
                    ...prev,
                    filter_availability: e.target.checked,
                  }))
                }
                className="w-5 h-5 rounded"
                style={{ accentColor: "var(--muted-gold)" }}
              />
              <span className="font-medium text-sm" style={{ color: "var(--deep-forest)" }}>
                Filter by specific dates
              </span>
            </label>

            {filters.filter_availability && (
              <div className="space-y-3 mt-3 pl-3 border-l-2" style={{ borderColor: "var(--muted-gold)" }}>
                <div>
                  <label className="text-xs font-medium block mb-2" style={{ color: "var(--deep-forest)" }}>
                    Check-in
                  </label>
                  <input
                    type="date"
                    value={filters.check_in_date}
                    onChange={(e) =>
                      setFilters((prev) => ({
                        ...prev,
                        check_in_date: e.target.value,
                      }))
                    }
                    className="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:border-transparent"
                    style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)", color: "var(--deep-forest)", "--tw-ring-color": "var(--muted-gold)" }}
                  />
                </div>
                <div>
                  <label className="text-xs font-medium block mb-2" style={{ color: "var(--deep-forest)" }}>
                    Check-out
                  </label>
                  <input
                    type="date"
                    value={filters.check_out_date}
                    onChange={(e) =>
                      setFilters((prev) => ({
                        ...prev,
                        check_out_date: e.target.value,
                      }))
                    }
                    className="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:border-transparent"
                    style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)", color: "var(--deep-forest)", "--tw-ring-color": "var(--muted-gold)" }}
                  />
                </div>
              </div>
            )}
          </div>
        </div>

        {/* Footer */}
        <div className="sticky bottom-0 border-t p-6 flex gap-3" style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)" }}>
          <button
            onClick={handleReset}
            className="flex-1 px-6 py-3 border-2 rounded-2xl font-semibold transition-colors"
            style={{ borderColor: "var(--soft-stone)", color: "var(--deep-forest)" }}
            onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--warm-sand)"; }}
            onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "transparent"; }}
          >
            Reset
          </button>
          <button
            onClick={handleApply}
            className="flex-1 px-6 py-3 rounded-2xl font-semibold transition-all shadow-lg hover:shadow-xl"
            style={{ backgroundColor: "var(--muted-gold)", color: "var(--deep-forest)" }}
            onMouseEnter={(e) => (e.target.style.opacity = 0.9)}
            onMouseLeave={(e) => (e.target.style.opacity = 1)}
          >
            Apply Filters
          </button>
        </div>

        {/* All Amenities Modal */}
        {showAllAmenities && (
          <div className="fixed inset-0 bg-black/50 dark:bg-black/70 z-[100] flex items-center justify-center p-4">
            <div className="rounded-2xl max-w-md w-full max-h-[70vh] overflow-y-auto shadow-2xl" style={{ backgroundColor: "var(--alpine-mist)" }}>
              <div className="sticky top-0 p-4 border-b flex items-center justify-between z-10" style={{ backgroundColor: "var(--alpine-mist)", borderColor: "var(--soft-stone)" }}>
                <h3 className="font-semibold text-lg" style={{ color: "var(--deep-forest)" }}>
                  All Amenities
                </h3>
                <button
                  onClick={() => setShowAllAmenities(false)}
                  className="p-1 rounded-full transition-colors"
                  style={{ color: "var(--deep-forest)" }}
                  onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
                  onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "transparent"; }}
                >
                  <X className="w-5 h-5" />
                </button>
              </div>

              <div className="p-4 space-y-3">
                <input
                  type="text"
                  placeholder="Search amenities..."
                  value={amenitiesSearch}
                  onChange={(e) => setAmenitiesSearch(e.target.value)}
                  className="w-full px-3 py-2 border rounded-lg text-sm focus:ring-2 focus:border-transparent"
                  style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)", color: "var(--deep-forest)", "--tw-ring-color": "var(--muted-gold)" }}
                />

                <div className="space-y-2 max-h-96 overflow-y-auto">
                  {amenitiesOptions
                    .filter((a) =>
                      a.name
                        .toLowerCase()
                        .includes(amenitiesSearch.toLowerCase())
                    )
                    .map((amenity) => (
                      <label
                        key={amenity.id}
                        className="flex items-center gap-3 p-3 rounded-lg cursor-pointer transition-colors"
                        style={{ backgroundColor: "var(--warm-sand)" }}
                        onMouseEnter={(e) => { e.currentTarget.style.backgroundColor = "var(--soft-stone)"; }}
                        onMouseLeave={(e) => { e.currentTarget.style.backgroundColor = "var(--warm-sand)"; }}
                      >
                        <input
                          type="checkbox"
                          checked={filters.amenities.includes(amenity.id)}
                          onChange={() =>
                            setFilters((prev) => ({
                              ...prev,
                              amenities: prev.amenities.includes(amenity.id)
                                ? prev.amenities.filter(
                                    (id) => id !== amenity.id
                                  )
                                : [...prev.amenities, amenity.id],
                            }))
                          }
                          className="w-4 h-4 rounded"
                          style={{ accentColor: "var(--muted-gold)" }}
                        />
                        <span className="text-sm font-medium" style={{ color: "var(--deep-forest)" }}>
                          {amenity.name}
                        </span>
                      </label>
                    ))}
                </div>
              </div>
            </div>
          </div>
        )}
      </div>
    </div>
  );
}
