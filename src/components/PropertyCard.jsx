import {
  Star,
  Wifi,
  MapPin,
  Navigation,
  Map,
  Heart,
  Bed,
  Bath,
  Users,
} from "lucide-react";
import { motion } from "framer-motion";
import { useCurrency } from "../context/CurrencyContext";
import { useWishlist } from "../context/WishlistContext";
import { WishlistSelectionModal } from "./Wishlist";
import { useState } from "react";

export default function PropertyCard({ property, onShowOnMap }) {
  const { symbol, convertPrice } = useCurrency();
  const { isPropertySaved, addProperty } = useWishlist();
  const [showWishlistModal, setShowWishlistModal] = useState(false);

  const {
    id,
    title,
    property_type,
    location_city,
    distance,
    bedrooms,
    bathrooms,
    guests_max,
    base_price,
    rating,
    review_count,
    images,
    amenities,
  } = property;

  // Get first image
  const imageUrl = images?.[0]?.image_url
    ? `https://bookholidayrental.com/${images[0].image_url}`
    : "https://via.placeholder.com/400x300?text=No+Image";

  // Calculate miles from km
  const miles = distance ? (distance * 0.621371).toFixed(1) : "N/A";

  // Get first amenity
  const displayAmenity = amenities?.[0] || null;

  const isSaved = isPropertySaved(property.id);

  const handleSaveClick = (e) => {
    e.stopPropagation();
    setShowWishlistModal(true);
  };

  const handleWishlistSelect = async (wishlistId) => {
    await addProperty(wishlistId, property.id);
  };

  return (
    <div
      className="group h-full rounded-3xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-300 hover:-translate-y-2 cursor-pointer border-2"
      style={{
        backgroundColor: "var(--alpine-mist)",
        borderColor: "var(--soft-stone)",
      }}
    >
      <style>{`
        .dark {
          --card-bg: var(--charcoal-moss);
          --card-text: var(--alpine-mist);
        }
      `}</style>

      <div
        onClick={() => window.open(`/#/property/${id}`, "_blank")}
        className="h-full flex flex-col cursor-pointer rounded-3xl"
      >
        {/* Image Container with Badges */}
        <div
          className="relative h-64 overflow-hidden rounded-t-2xl"
          style={{ backgroundColor: "var(--soft-stone)" }}
        >
          <img
            src={imageUrl}
            alt={title}
            className="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
          />

          {/* Hover overlay */}
          <div className="absolute inset-0 bg-gradient-to-t from-black/60 via-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center">
            <span
              className="font-semibold"
              style={{ color: "var(--alpine-mist)" }}
            >
              View Property
            </span>
          </div>

          {/* Rating Badge - Hidden */}
          <div
            className="absolute top-4 left-4 rounded-full px-3 py-2 flex items-center gap-1.5 hidden"
            style={{
              backgroundColor: "var(--alpine-mist)",
              border: "1px solid var(--soft-stone)",
            }}
          >
            <Star
              className="w-4 h-4"
              style={{ fill: "var(--muted-gold)", color: "var(--muted-gold)" }}
            />
            <span
              className="font-semibold text-sm"
              style={{ color: "var(--deep-forest)" }}
            >
              {rating?.toFixed(1) || "N/A"}
            </span>
            {review_count > 0 && (
              <span className="text-xs" style={{ color: "var(--soft-stone)" }}>
                ({review_count})
              </span>
            )}
          </div>

          {/* Distance Badge - Light Mode */}
          <div
            className="absolute top-4 right-4 rounded-full px-3 py-2 flex items-center gap-1.5 dark:hidden shadow-lg"
            style={{
              backgroundColor: "var(--alpine-mist)",
              border: "1px solid var(--soft-stone)",
            }}
          >
            <Navigation
              className="w-4 h-4"
              style={{ color: "var(--muted-gold)" }}
            />
            <span
              className="font-semibold text-sm"
              style={{ color: "var(--deep-forest)" }}
            >
              {miles} mi
            </span>
          </div>

          {/* Distance Badge - Dark Mode */}
          <div
            className="absolute top-4 right-4 rounded-full px-3 py-2 flex items-center gap-1.5 hidden dark:flex shadow-lg"
            style={{
              backgroundColor: "var(--charcoal-moss)",
              border: "1px solid var(--soft-stone)",
            }}
          >
            <Navigation
              className="w-4 h-4"
              style={{ color: "var(--muted-gold)" }}
            />
            <span
              className="font-semibold text-sm"
              style={{ color: "var(--alpine-mist)" }}
            >
              {miles} mi
            </span>
          </div>
        </div>

        {/* Content - Light Mode */}
        <div
          className="flex-1 p-6 flex flex-col justify-between dark:hidden"
          style={{ backgroundColor: "var(--alpine-mist)" }}
        >
          {/* Title and Location */}
          <div className="mb-4">
            <div className="flex items-center gap-2 mb-2">
              <MapPin
                className="w-4 h-4 flex-shrink-0"
                style={{ color: "var(--muted-gold)" }}
              />
              <p
                className="text-sm font-semibold line-clamp-1"
                style={{ color: "var(--deep-forest)" }}
              >
                {location_city}
              </p>
            </div>
            <h3
              className="text-lg font-serif line-clamp-2 mb-3 leading-snug"
              style={{ color: "var(--deep-forest)" }}
            >
              {bedrooms}-bedroom {property_type || "Home"}
            </h3>
            <p
              className="text-sm line-clamp-2 font-medium"
              style={{ color: "var(--soft-stone)" }}
            >
              {title}
            </p>
          </div>

          {/* Beds, Baths, and Amenity Row */}
          <div
            className="flex items-center justify-between gap-2 mb-6 pb-6"
            style={{
              borderBottomColor: "var(--soft-stone)",
              borderBottomWidth: "1px",
            }}
          >
            <div className="flex gap-4 text-sm">
              <div
                className="flex items-center gap-1.5 font-semibold"
                style={{ color: "var(--deep-forest)" }}
              >
                <Bed
                  className="w-4 h-4"
                  style={{ color: "var(--muted-gold)" }}
                />
                <span>{bedrooms}</span>
              </div>
              <div
                className="flex items-center gap-1.5 font-semibold"
                style={{ color: "var(--deep-forest)" }}
              >
                <Bath
                  className="w-4 h-4"
                  style={{ color: "var(--muted-gold)" }}
                />
                <span>{bathrooms}</span>
              </div>
              <div
                className="flex items-center gap-1.5 font-semibold"
                style={{ color: "var(--deep-forest)" }}
              >
                <Users
                  className="w-4 h-4"
                  style={{ color: "var(--muted-gold)" }}
                />
                <span>{guests_max}</span>
              </div>
            </div>

            {/* Amenity Badge */}
            {displayAmenity && (
              <div
                className="flex items-center gap-2 px-3 py-1.5 rounded-full border"
                style={{
                  backgroundColor: "var(--warm-sand)",
                  borderColor: "var(--muted-gold)",
                  borderWidth: "2px",
                }}
              >
                {displayAmenity.name === "Wi-Fi" && (
                  <Wifi
                    className="w-4 h-4"
                    style={{ color: "var(--muted-gold)" }}
                  />
                )}
                <span
                  className="text-xs font-bold"
                  style={{ color: "var(--deep-forest)" }}
                >
                  {displayAmenity.name}
                </span>
              </div>
            )}
          </div>

          {/* Price and Action Buttons */}
          <div className="flex items-baseline justify-between gap-3">
            <div>
              <p
                className="text-xs font-semibold uppercase tracking-wide mb-1"
                style={{ color: "var(--soft-stone)" }}
              >
                Starting from
              </p>
              <div className="flex items-baseline gap-1.5">
                <span
                  className="text-2xl font-bold"
                  style={{ color: "var(--deep-forest)" }}
                >
                  {symbol}
                  {convertPrice(parseFloat(base_price)).toFixed(0)}
                </span>
                <span
                  className="text-sm font-medium"
                  style={{ color: "var(--soft-stone)" }}
                >
                  /night
                </span>
              </div>
            </div>
            <div className="flex gap-2">
              {/* Heart Button (Save) */}
              <motion.button
                onClick={handleSaveClick}
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                className="h-12 w-12 rounded-full flex items-center justify-center transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1"
                style={{
                  backgroundColor: isSaved ? "#fef3f3" : "var(--warm-sand)",
                  borderColor: isSaved ? "#d4183d" : "var(--soft-stone)",
                  borderWidth: "2px",
                }}
                title={isSaved ? "Saved to wishlist" : "Add to wishlist"}
              >
                <Heart
                  className={`w-5 h-5 transition-all duration-300`}
                  style={{
                    color: isSaved ? "#d4183d" : "var(--soft-stone)",
                    fill: isSaved ? "#d4183d" : "none",
                  }}
                />
              </motion.button>

              {/* Show on Map Button */}
              {onShowOnMap && (
                <motion.button
                  onClick={(e) => {
                    e.stopPropagation();
                    onShowOnMap(property.id);
                  }}
                  whileHover={{ scale: 1.05 }}
                  whileTap={{ scale: 0.95 }}
                  className="h-12 w-12 rounded-full flex items-center justify-center transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1"
                  style={{
                    backgroundColor: "var(--warm-sand)",
                    borderColor: "var(--soft-stone)",
                    borderWidth: "1px",
                  }}
                  title="Show on map"
                >
                  <Map
                    className="w-5 h-5"
                    style={{ color: "var(--muted-gold)" }}
                  />
                </motion.button>
              )}

              {/* View Property Arrow */}
              <div
                className="h-12 w-12 rounded-full flex items-center justify-center transition-all cursor-pointer"
                style={{
                  backgroundColor: "var(--warm-sand)",
                  borderColor: "var(--soft-stone)",
                  borderWidth: "1px",
                }}
              >
                <span
                  className="font-bold text-lg"
                  style={{ color: "var(--muted-gold)" }}
                >
                  →
                </span>
              </div>
            </div>
          </div>
        </div>

        {/* Content - Dark Mode */}
        <div
          className="flex-1 p-6 flex flex-col justify-between hidden dark:flex"
          style={{ backgroundColor: "var(--charcoal-moss)" }}
        >
          {/* Title and Location */}
          <div className="mb-4">
            <div className="flex items-center gap-2 mb-2">
              <MapPin
                className="w-4 h-4 flex-shrink-0"
                style={{ color: "var(--muted-gold)" }}
              />
              <p
                className="text-sm font-semibold line-clamp-1"
                style={{ color: "var(--alpine-mist)" }}
              >
                {location_city}
              </p>
            </div>
            <h3
              className="text-lg font-serif line-clamp-2 mb-3 leading-snug"
              style={{ color: "var(--alpine-mist)" }}
            >
              {bedrooms}-bedroom {property_type || "Home"}
            </h3>
            <p
              className="text-sm line-clamp-2 font-medium"
              style={{ color: "var(--soft-stone)" }}
            >
              {title}
            </p>
          </div>

          {/* Beds, Baths, and Amenity Row */}
          <div
            className="flex items-center justify-between gap-2 mb-6 pb-6"
            style={{
              borderBottomColor: "var(--soft-stone)",
              borderBottomWidth: "1px",
            }}
          >
            <div className="flex gap-4 text-sm">
              <div
                className="flex items-center gap-1.5 font-semibold"
                style={{ color: "var(--alpine-mist)" }}
              >
                <Bed
                  className="w-4 h-4"
                  style={{ color: "var(--muted-gold)" }}
                />
                <span>{bedrooms}</span>
              </div>
              <div
                className="flex items-center gap-1.5 font-semibold"
                style={{ color: "var(--alpine-mist)" }}
              >
                <Bath
                  className="w-4 h-4"
                  style={{ color: "var(--muted-gold)" }}
                />
                <span>{bathrooms}</span>
              </div>
              <div
                className="flex items-center gap-1.5 font-semibold"
                style={{ color: "var(--alpine-mist)" }}
              >
                <Users
                  className="w-4 h-4"
                  style={{ color: "var(--muted-gold)" }}
                />
                <span>{guests_max}</span>
              </div>
            </div>

            {/* Amenity Badge */}
            {displayAmenity && (
              <div
                className="flex items-center gap-2 px-3 py-1.5 rounded-full border"
                style={{
                  backgroundColor: "var(--deep-forest)",
                  borderColor: "var(--muted-gold)",
                  borderWidth: "2px",
                }}
              >
                {displayAmenity.name === "Wi-Fi" && (
                  <Wifi
                    className="w-4 h-4"
                    style={{ color: "var(--muted-gold)" }}
                  />
                )}
                <span
                  className="text-xs font-bold"
                  style={{ color: "var(--muted-gold)" }}
                >
                  {displayAmenity.name}
                </span>
              </div>
            )}
          </div>

          {/* Price and Action Buttons */}
          <div className="flex items-baseline justify-between gap-3">
            <div>
              <p
                className="text-xs font-semibold uppercase tracking-wide mb-1"
                style={{ color: "var(--soft-stone)" }}
              >
                Starting from
              </p>
              <div className="flex items-baseline gap-1.5">
                <span
                  className="text-2xl font-bold"
                  style={{ color: "var(--alpine-mist)" }}
                >
                  {symbol}
                  {convertPrice(parseFloat(base_price)).toFixed(0)}
                </span>
                <span
                  className="text-sm font-medium"
                  style={{ color: "var(--soft-stone)" }}
                >
                  /night
                </span>
              </div>
            </div>
            <div className="flex gap-2">
              {/* Heart Button (Save) */}
              <motion.button
                onClick={handleSaveClick}
                whileHover={{ scale: 1.05 }}
                whileTap={{ scale: 0.95 }}
                className="h-12 w-12 rounded-full flex items-center justify-center transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1"
                style={{
                  backgroundColor: isSaved ? "#2a1c1c" : "var(--deep-forest)",
                  borderColor: isSaved ? "#d4183d" : "var(--soft-stone)",
                  borderWidth: "2px",
                }}
                title={isSaved ? "Saved to wishlist" : "Add to wishlist"}
              >
                <Heart
                  className={`w-5 h-5 transition-all duration-300`}
                  style={{
                    color: isSaved ? "#d4183d" : "var(--soft-stone)",
                    fill: isSaved ? "#d4183d" : "none",
                  }}
                />
              </motion.button>

              {/* Show on Map Button */}
              {onShowOnMap && (
                <motion.button
                  onClick={(e) => {
                    e.stopPropagation();
                    onShowOnMap(property.id);
                  }}
                  whileHover={{ scale: 1.05 }}
                  whileTap={{ scale: 0.95 }}
                  className="h-12 w-12 rounded-full flex items-center justify-center transition-all duration-300 shadow-md hover:shadow-lg hover:-translate-y-1"
                  style={{
                    backgroundColor: "var(--deep-forest)",
                    borderColor: "var(--soft-stone)",
                    borderWidth: "1px",
                  }}
                  title="Show on map"
                >
                  <Map
                    className="w-5 h-5"
                    style={{ color: "var(--muted-gold)" }}
                  />
                </motion.button>
              )}

              {/* View Property Arrow */}
              <div
                className="h-12 w-12 rounded-full flex items-center justify-center transition-all cursor-pointer"
                style={{
                  backgroundColor: "var(--deep-forest)",
                  borderColor: "var(--soft-stone)",
                  borderWidth: "1px",
                }}
              >
                <span
                  className="font-bold text-lg"
                  style={{ color: "var(--muted-gold)" }}
                >
                  →
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>

      {/* Wishlist Selection Modal */}
      <WishlistSelectionModal
        isOpen={showWishlistModal}
        onClose={() => setShowWishlistModal(false)}
        onSelect={handleWishlistSelect}
        propertyId={property.id}
      />
    </div>
  );
}
