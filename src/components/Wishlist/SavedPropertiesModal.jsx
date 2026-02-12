/**
 * SavedPropertiesModal
 * Shows all wishlists with expandable property cards
 * Allows removing properties and deleting wishlists
 * Design: Grid-based expandable lists with property preview cards
 */

import { useState, useEffect } from "react";
import { motion, AnimatePresence } from "framer-motion";
import {
  X,
  ChevronDown,
  Trash2,
  MapPin,
  DollarSign,
  Plus,
  Heart,
} from "lucide-react";
import { useWishlist } from "@/context/WishlistContext";
import { useCurrency } from "@/context/CurrencyContext";
import { getImageUrl, getPropertyDetail } from "@/api/axiosClient";
import { CreateWishlistModal } from "./CreateWishlistModal";

export function SavedPropertiesModal({ isOpen, onClose }) {
  const [expandedListId, setExpandedListId] = useState(null);
  const [isLoading, setIsLoading] = useState(false);
  const [isLoadingDetails, setIsLoadingDetails] = useState(false);
  const [showCreateModal, setShowCreateModal] = useState(false);
  const [propertyDetails, setPropertyDetails] = useState({});
  const {
    wishlists,
    fetchWishlists,
    removeProperty,
    deleteWishlist,
    createWishlist,
  } = useWishlist();
  const { currency } = useCurrency();

  // Expand first list on open
  useEffect(() => {
    if (isOpen && wishlists.length > 0 && expandedListId === null) {
      setExpandedListId(wishlists[0].id);
    }
  }, [isOpen, wishlists, expandedListId]);

  // Fetch property details
  useEffect(() => {
    const fetchPropertyDetails = async () => {
      const propertyIdsToFetch = new Set();
      wishlists.forEach((list) => {
        if (list.properties && list.properties.length > 0) {
          list.properties.forEach((prop) => {
            const propId =
              typeof prop === "object" ? prop.id || prop.property_id : prop;
            if (Number(propId) && !propertyDetails[propId]) {
              propertyIdsToFetch.add(propId);
            }
          });
        }
      });

      if (propertyIdsToFetch.size > 0) {
        setIsLoadingDetails(true);
        try {
          const promises = Array.from(propertyIdsToFetch).map((propId) =>
            getPropertyDetail(propId)
              .then((response) => {
                if (response?.data?.success || response?.data) {
                  const propData = Array.isArray(response.data?.data)
                    ? response.data.data[0]
                    : response.data?.property ||
                      response.data?.data ||
                      response.data;
                  return { id: Number(propId), data: propData };
                }
              })
              .catch((err) => {
                console.error(`Error fetching property ${propId}:`, err);
                return null;
              }),
          );

          const results = await Promise.all(promises);
          const newDetails = { ...propertyDetails };
          results.forEach((result) => {
            if (result) {
              newDetails[result.id] = result.data;
            }
          });
          setPropertyDetails(newDetails);
        } catch (err) {
          console.error("Error fetching property details:", err);
        } finally {
          setIsLoadingDetails(false);
        }
      }
    };

    if (isOpen && wishlists.length > 0) {
      fetchPropertyDetails();
    }
  }, [isOpen, wishlists]);

  const handleToggleList = (listId) => {
    setExpandedListId(expandedListId === listId ? null : listId);
  };

  const handleRemoveProperty = async (wishlistId, propertyId) => {
    setIsLoading(true);
    await removeProperty(wishlistId, propertyId);
    setIsLoading(false);
  };

  const handleDeleteWishlist = async (wishlistId, listName) => {
    if (
      window.confirm(
        `Delete "${listName}" and all ${
          wishlists.find((l) => l.id === wishlistId)?.properties?.length || 0
        } saved properties?`,
      )
    ) {
      setIsLoading(true);
      await deleteWishlist(wishlistId);
      setIsLoading(false);

      if (expandedListId === wishlistId) {
        setExpandedListId(null);
      }
    }
  };

  const handleCreateWishlistSuccess = (newListId) => {
    setShowCreateModal(false);
    setExpandedListId(newListId);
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
              <div className="w-full max-w-2xl !bg-background rounded-[1.5rem] shadow-2xl overflow-hidden flex flex-col max-h-[85vh]">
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
                          className="text-2xl font-bold text-foreground"
                          style={{ fontFamily: "var(--font-serif)" }}
                        >
                          Saved Properties
                        </h2>
                        <p className="text-xs text-muted-foreground">
                          {wishlists.length} list
                          {wishlists.length !== 1 ? "s" : ""}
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

                {/* Content */}
                <div className="flex-1 overflow-y-auto p-6">
                  {wishlists.length === 0 ? (
                    /* Empty State */
                    <motion.div
                      initial={{ opacity: 0, y: 10 }}
                      animate={{ opacity: 1, y: 0 }}
                      className="text-center py-12"
                    >
                      <div className="mb-4 flex justify-center">
                        <div className="p-3 rounded-full bg-accent/20">
                          <Heart
                            size={48}
                            className="text-muted-foreground"
                          />
                        </div>
                      </div>
                      <p className="text-muted-foreground mb-2 font-medium">
                        No saved properties yet
                      </p>
                      <p className="text-sm text-muted-foreground/80 mb-6">
                        Start saving your favorite properties to build wishlists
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
                    /* Wishlists */
                    <div className="space-y-3">
                      <AnimatePresence>
                        {wishlists.map((list, listIndex) => {
                          const isExpanded = expandedListId === list.id;
                          const propertyCount = list.properties?.length || 0;

                          return (
                            <motion.div
                              key={list.id}
                              initial={{ opacity: 0, y: 10 }}
                              animate={{ opacity: 1, y: 0 }}
                              exit={{ opacity: 0, y: -10 }}
                              transition={{ delay: listIndex * 0.05 }}
                              className="overflow-hidden rounded-lg border-2 border-border/20 hover:border-accent/50 transition-colors"
                            >
                              {/* List Header */}
                              <motion.button
                                onClick={() => handleToggleList(list.id)}
                                className="w-full p-4 bg-gradient-to-r from-background/5 to-transparent hover:from-background/10 transition-colors flex items-center justify-between"
                              >
                                <div className="flex-1 text-left">
                                  <h3 className="font-semibold text-foreground">
                                    {list.list_name}
                                  </h3>
                                  <p className="text-sm text-muted-foreground">
                                    {propertyCount}{" "}
                                    {propertyCount === 1
                                      ? "property"
                                      : "properties"}
                                  </p>
                                </div>
                                <motion.div
                                  animate={{ rotate: isExpanded ? 180 : 0 }}
                                  transition={{ duration: 0.3 }}
                                >
                                  <ChevronDown
                                    size={20}
                                    className="text-accent"
                                  />
                                </motion.div>
                              </motion.button>

                              {/* List Content - Expandable */}
                              <AnimatePresence>
                                {isExpanded && (
                                  <motion.div
                                    initial={{ opacity: 0, height: 0 }}
                                    animate={{ opacity: 1, height: "auto" }}
                                    exit={{ opacity: 0, height: 0 }}
                                    transition={{ duration: 0.3 }}
                                    className="border-t border-border/20 bg-background/50 p-4"
                                  >
                                    {propertyCount === 0 ? (
                                      <p className="text-center text-muted py-4">
                                        No properties in this list yet
                                      </p>
                                    ) : isLoadingDetails ? (
                                      <div className="flex justify-center py-6">
                                        <motion.div
                                          animate={{ rotate: 360 }}
                                          transition={{
                                            duration: 2,
                                            repeat: Infinity,
                                            ease: "linear",
                                          }}
                                          className="rounded-full h-8 w-8 border-2 border-accent/30 border-t-accent"
                                        />
                                      </div>
                                    ) : (
                                      <div className="space-y-3">
                                        {list.properties?.map(
                                          (property, propIndex) => {
                                            const propId =
                                              typeof property === "object"
                                                ? property.id ||
                                                  property.property_id
                                                : property;
                                            const propData =
                                              propertyDetails[propId];

                                            return (
                                              <PropertyCard
                                                key={`${list.id}-${propId}-${propIndex}`}
                                                property={propData}
                                                onRemove={() =>
                                                  handleRemoveProperty(
                                                    list.id,
                                                    propId,
                                                  )
                                                }
                                                isLoading={isLoading}
                                              />
                                            );
                                          },
                                        )}
                                      </div>
                                    )}
                                  </motion.div>
                                )}
                              </AnimatePresence>

                              {/* List Footer - Delete Button */}
                              {isExpanded && (
                                <motion.div
                                  initial={{ opacity: 0 }}
                                  animate={{ opacity: 1 }}
                                  exit={{ opacity: 0 }}
                                  className="border-t border-border/20 p-3 flex justify-end"
                                >
                                  <motion.button
                                    whileHover={{ scale: 1.05 }}
                                    whileTap={{ scale: 0.95 }}
                                    onClick={() =>
                                      handleDeleteWishlist(
                                        list.id,
                                        list.list_name,
                                      )
                                    }
                                    disabled={isLoading}
                                    className="inline-flex items-center gap-2 px-3 py-2 rounded-lg text-red-600 hover:bg-red-50 transition-colors disabled:opacity-50"
                                  >
                                    <Trash2 size={16} />
                                    <span className="text-sm font-medium">
                                      Delete List
                                    </span>
                                  </motion.button>
                                </motion.div>
                              )}
                            </motion.div>
                          );
                        })}
                      </AnimatePresence>
                    </div>
                  )}
                </div>

                {/* Footer - Create Button */}
                {wishlists.length > 0 && (
                  <div className="border-t border-border/20 p-6 pt-4 flex-shrink-0">
                    <motion.button
                      whileHover={{ scale: 1.02 }}
                      whileTap={{ scale: 0.98 }}
                      onClick={() => setShowCreateModal(true)}
                      className="w-full py-3 rounded-lg border-2 border-dashed border-accent text-accent font-semibold hover:bg-accent/10 transition-colors flex items-center justify-center gap-2"
                    >
                      <Plus size={18} />
                      Create New List
                    </motion.button>
                  </div>
                )}
              </div>
            </motion.div>
          </>
        )}
      </AnimatePresence>

      {/* Create Wishlist Modal */}
      <CreateWishlistModal
        isOpen={showCreateModal}
        onClose={() => setShowCreateModal(false)}
        onSuccess={handleCreateWishlistSuccess}
      />
    </>
  );
}

/**
 * PropertyCard Component
 * Displays individual saved property with image, title, location, and price
 * Maps API response fields to display fields
 */
function PropertyCard({ property, onRemove, isLoading }) {
  const { convertPrice, symbol } = useCurrency();

  if (!property || !property.id) return null;

  // Debug: Log the property object to see what fields are available
  console.log("PropertyCard data:", {
    id: property.id,
    title: property.title,
    location_city: property.location_city,
    base_price: property.base_price,
    images: property.images,
    image_url: property.image_url,
    primary_image_url: property.primary_image_url,
    image: property.image,
    allKeys: Object.keys(property),
  });

  // Map API response field names to display fields
  const propertyName = property.title || "Untitled Property";
  const location = property.location_city || property.location || "Unknown Location";
  const price = property.base_price || property.price || 0;

  // Get the first image from the images array or fallback to direct image URL
  let image = null;
  if (
    property.images &&
    Array.isArray(property.images) &&
    property.images.length > 0
  ) {
    image = property.images[0].image_url;
  } else {
    image = property.image_url || property.primary_image_url || property.image;
  }

  return (
    <motion.div
      initial={{ opacity: 0, y: 10 }}
      animate={{ opacity: 1, y: 0 }}
      className="flex gap-4 p-3 rounded-lg bg-background border border-border/10 hover:border-accent/30 transition-colors group"
    >
      {/* Image */}
      <div className="flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden bg-muted/20">
        {image ? (
          <img
            src={getImageUrl(image)}
            alt={propertyName}
            className="w-full h-full object-cover"
            onError={(e) => {
              e.target.src = "/assets/placeholder.jpg";
            }}
          />
        ) : (
          <div className="w-full h-full flex items-center justify-center">
            <MapPin size={20} className="text-muted" />
          </div>
        )}
      </div>

      {/* Details */}
      <div className="flex-1 min-w-0">
        <h4 className="font-semibold text-foreground truncate">
          {propertyName}
        </h4>
        <div className="flex items-center gap-1 text-sm text-muted-foreground mt-1">
          <MapPin size={14} className="flex-shrink-0" />
          <span className="truncate">{location}</span>
        </div>
        <div className="flex items-center gap-1 text-sm font-semibold text-accent mt-1">
          {symbol}
          {Math.round(convertPrice(price)).toLocaleString()}
          <span className="text-xs font-normal text-muted-foreground">/night</span>
        </div>
      </div>

      {/* Remove Button */}
      <motion.button
        whileHover={{ scale: 1.1 }}
        whileTap={{ scale: 0.9 }}
        onClick={onRemove}
        disabled={isLoading}
        className="flex-shrink-0 p-2 rounded-lg text-red-500 hover:bg-red-50 transition-colors disabled:opacity-50"
        title="Remove from wishlist"
      >
        <Trash2 size={16} />
      </motion.button>
    </motion.div>
  );
}
