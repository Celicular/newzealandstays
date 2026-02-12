import PropertyCard from "./PropertyCard";
import { useState, useEffect } from "react";

export function PropertyGrid({ properties, isLoading, onShowOnMap, onDisplayCountChange }) {
  const [displayCount, setDisplayCount] = useState(12);
  const [selectedGuests, setSelectedGuests] = useState(null);



  // Load selected guests from localStorage
  useEffect(() => {
    const guests = JSON.parse(localStorage.getItem("selectedGuests"));
    setSelectedGuests(guests);
  }, []);

  // Reset display count when properties change
  useEffect(() => {
    setDisplayCount(12);
    onDisplayCountChange?.(12);
  }, [properties, onDisplayCountChange]);

  // Filter properties based on guest capacity
  const totalGuests = selectedGuests
    ? (selectedGuests.adults || 0) + (selectedGuests.children || 0)
    : 0;

  const filteredProperties = properties.filter((property) => {
    // If no guests selected, show all properties
    if (totalGuests === 0) return true;
    // If guests_max is not set or is 0, show the property (missing data)
    if (!property.guests_max) return true;
    // If guests selected and guests_max exists, only show properties that can accommodate them
    return property.guests_max >= totalGuests;
  });

  const displayedProperties = filteredProperties.slice(0, displayCount);
  const hasMore = displayCount < filteredProperties.length;

  const handleShowMore = () => {
    setDisplayCount((prev) => prev + 12);
  };

  // Notify parent of actual displayed count (not displayCount which can exceed filtered length)
  useEffect(() => {
    onDisplayCountChange?.(displayedProperties.length);
  }, [displayedProperties.length, onDisplayCountChange]);

  if (isLoading) {
    return (
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-8">
        {[...Array(12)].map((_, i) => (
          <div
            key={i}
            className="rounded-2xl overflow-hidden shadow-lg animate-pulse"
            style={{ backgroundColor: "var(--warm-sand)", borderColor: "var(--soft-stone)", borderWidth: "1px" }}
          >
            {/* Image Skeleton */}
            <div className="h-48" style={{ backgroundColor: "var(--soft-stone)" }}></div>

            {/* Content Skeleton */}
            <div className="p-4 space-y-4">
              {/* Title Skeleton */}
              <div className="h-5 rounded w-3/4" style={{ backgroundColor: "var(--soft-stone)" }}></div>

              {/* Location Skeleton */}
              <div className="h-4 rounded w-1/2" style={{ backgroundColor: "var(--soft-stone)" }}></div>

              {/* Description Skeleton */}
              <div className="space-y-2">
                <div className="h-3 rounded w-full" style={{ backgroundColor: "var(--soft-stone)" }}></div>
                <div className="h-3 rounded w-5/6" style={{ backgroundColor: "var(--soft-stone)" }}></div>
              </div>

              {/* Rating and Price Skeleton */}
              <div className="flex justify-between items-center pt-2">
                <div className="h-4 rounded w-1/4" style={{ backgroundColor: "var(--soft-stone)" }}></div>
                <div className="h-5 rounded w-1/3" style={{ backgroundColor: "var(--soft-stone)" }}></div>
              </div>
            </div>
          </div>
        ))}
      </div>
    );
  }

  if (properties.length === 0) {
    return (
      <div className="text-center py-12">
        <p style={{ color: "var(--soft-stone)" }}>
          No properties found. Try adjusting your search.
        </p>
      </div>
    );
  }

  if (filteredProperties.length === 0) {
    return (
      <div className="text-center py-12">
        <p style={{ color: "var(--soft-stone)" }}>
          No properties found that can accommodate {totalGuests}{" "}
          {totalGuests === 1 ? "guest" : "guests"}. Try searching with fewer
          guests.
        </p>
      </div>
    );
  }

  return (
    <div className="space-y-8">
      {/* Header with Properties Count */}
      <div>
        <h2 className="text-2xl font-bold mb-2" style={{ color: "var(--deep-forest)" }}>
          Available Stays
        </h2>
        <p className="font-semibold" style={{ color: "var(--deep-forest)" }}>
          Showing {displayedProperties.length} out of {filteredProperties.length} properties found
        </p>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-8">
        {displayedProperties.map((property) => (
          <PropertyCard
            key={property.id}
            property={property}
            onShowOnMap={onShowOnMap}
          />
        ))}
      </div>

      {hasMore && (
        <div className="flex justify-center pt-8">
          <button
            onClick={handleShowMore}
            className="px-8 py-3 rounded-xl font-medium transition-all duration-300 shadow-lg hover:shadow-xl text-slate-900"
            style={{ backgroundColor: "var(--muted-gold)" }}
            onMouseEnter={(e) => (e.target.style.opacity = 0.9)}
            onMouseLeave={(e) => (e.target.style.opacity = 1)}
          >
            Show More
          </button>
        </div>
      )}
    </div>
  );
}
