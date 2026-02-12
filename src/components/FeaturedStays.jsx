import { Heart, MapPin, Loader } from "lucide-react";
import { motion } from "framer-motion";
import { useState, useEffect } from "react";
import propertyAPI from "@/api/propertyAPI";
import { useWishlist } from "@/context/WishlistContext";

function StayCard({ stay, onCardClick }) {
  const [isHovered, setIsHovered] = useState(false);
  const { isPropertySaved, wishlists, addProperty, removeProperty, hasInitialized } = useWishlist();
  const [isWishlisted, setIsWishlisted] = useState(false);

  // Sync wishlist state with context
  useEffect(() => {
    if (hasInitialized) {
      setIsWishlisted(isPropertySaved(stay.id));
    }
  }, [hasInitialized, stay.id, isPropertySaved]);

  const handleWishlistToggle = async (e) => {
    e.stopPropagation();
    
    if (!hasInitialized || wishlists.length === 0) {
      console.warn("Wishlists not initialized");
      return;
    }

    try {
      if (isWishlisted) {
        // Remove from wishlist
        const wishlistId = wishlists[0].id;
        await removeProperty(wishlistId, stay.id);
        setIsWishlisted(false);
      } else {
        // Add to wishlist
        const wishlistId = wishlists[0].id;
        await addProperty(wishlistId, stay.id);
        setIsWishlisted(true);
      }
    } catch (err) {
      console.error("Error toggling wishlist:", err);
    }
  };

  return (
    <motion.div
      initial={{ opacity: 0, y: 40 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      transition={{ duration: 0.6, ease: "easeOut" }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      className="group cursor-pointer"
      onClick={() => onCardClick(stay.id)}
    >
      <div className="relative overflow-hidden rounded-[1.75rem] aspect-[4/5] mb-6">
        <motion.img
          src={stay.image}
          alt={stay.name}
          className="w-full h-full object-cover"
          animate={{ scale: isHovered ? 1.05 : 1 }}
          transition={{ duration: 0.5, ease: "easeOut" }}
        />
        <motion.button
          initial={{ opacity: 0 }}
          animate={{ opacity: isHovered ? 1 : 0 }}
          transition={{ duration: 0.3 }}
          onClick={handleWishlistToggle}
          className="absolute top-6 right-6 p-3 bg-[var(--warm-sand)] dark:bg-[var(--deep-forest)] rounded-full shadow-lg hover:scale-110 transition-transform"
          title={isWishlisted ? "Remove from wishlist" : "Add to wishlist"}
        >
          <Heart
            size={20}
            className={
              isWishlisted
                ? "fill-[var(--muted-gold)] text-[var(--muted-gold)]"
                : "text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
            }
          />
        </motion.button>
      </div>

      <div className="space-y-3 px-2">
        <h3 className="text-2xl" style={{ fontFamily: "var(--font-serif)" }}>
          {stay.name}
        </h3>
        <div className="flex items-center space-x-2 text-sm opacity-70">
          <MapPin size={16} />
          <span>{stay.region}</span>
        </div>
        <div className="relative inline-block">
          <p className="text-lg font-light">
            <span className="font-medium">{stay.currency} ${stay.price}</span> per night
          </p>
          <motion.div
            initial={{ width: 0 }}
            animate={{ width: isHovered ? "100%" : 0 }}
            transition={{ duration: 0.4, ease: "easeOut" }}
            className="absolute bottom-0 left-0 h-0.5 bg-[var(--muted-gold)]"
          />
        </div>
      </div>
    </motion.div>
  );
}

export default function FeaturedStays() {
  const [stays, setStays] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  const handleCardClick = (propertyId) => {
    // Open in new tab
    window.open(`/#/property/${propertyId}`, '_blank');
  };

  useEffect(() => {
    const fetchFeaturedProperties = async () => {
      try {
        setLoading(true);
        setError(null);
        
        // Fetch featured properties from API with type=nz and limit=3
        const response = await propertyAPI.getFeaturedProperties('nz', 3);
        
        // Handle different response structures from axios
        let properties = [];
        
        // Check if response.data is an array directly (from some response interceptors)
        if (Array.isArray(response?.data)) {
          properties = response.data;
        } 
        // Check if response.data has success and data properties
        else if (response?.data?.success && Array.isArray(response.data.data)) {
          properties = response.data.data;
        }
        
        if (properties && properties.length > 0) {
          // Transform API response to match stay card format
          const transformedStays = properties.map((property) => ({
            id: property.id,
            name: property.title,
            region: property.location_city || 'New Zealand',
            price: parseFloat(property.base_price) || 0,
            currency: property.currency || 'USD',
            // Use first image if available, otherwise use a placeholder
            image: property.images && property.images.length > 0 
              ? `https://bookholidayrental.com/${property.images[0].image_url}`
              : 'https://images.unsplash.com/photo-1608619485325-1b9b10b15101?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxuZXclMjB6ZWFsYW5kJTIwbHV4dXJ5JTIwbG9kZ2UlMjBpbnRlcmlvcnxlbnwxfHx8fDE3NzA3MzkxOTZ8MA&ixlib=rb-4.1.0&q=80&w=1080',
          }));
          
          setStays(transformedStays);
        } else {
          console.error('No properties found in response:', response?.data);
          setError('No featured properties available');
        }
      } catch (err) {
        console.error('Error fetching featured properties:', err);
        setError(err.message || 'Failed to load featured properties');
      } finally {
        setLoading(false);
      }
    };

    fetchFeaturedProperties();
  }, []);

  return (
    <section id="lodges" className="py-32 px-6 lg:px-12">
      <div className="max-w-[1400px] mx-auto">
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="text-center mb-20"
        >
          <h2
            className="text-4xl md:text-5xl mb-6"
            style={{ fontFamily: "var(--font-serif)" }}
          >
            Featured Stays
          </h2>
          <p className="text-lg opacity-80 max-w-2xl mx-auto leading-relaxed">
            Hand-selected properties that embody New Zealand's natural elegance
            and refined hospitality.
          </p>
        </motion.div>

        {loading && (
          <div className="flex justify-center items-center py-20">
            <Loader size={40} className="animate-spin opacity-60" />
          </div>
        )}

        {error && (
          <div className="text-center py-20 text-red-600">
            <p>Unable to load featured properties. Please try again later.</p>
            <p className="text-sm opacity-70 mt-2">{error}</p>
          </div>
        )}

        {!loading && !error && stays.length > 0 && (
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-12">
            {stays.map((stay) => (
              <StayCard key={stay.id} stay={stay} onCardClick={handleCardClick} />
            ))}
          </div>
        )}

        {!loading && !error && stays.length === 0 && (
          <div className="text-center py-20 opacity-70">
            <p>No featured properties available at this time.</p>
          </div>
        )}
      </div>
    </section>
  );
}
