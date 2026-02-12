import { motion } from "framer-motion";
import { useState, useEffect } from "react";
import { TrendingDown } from "lucide-react";
import propertyAPI from "../api/propertyAPI";

function DealCard({ deal }) {
  const [isHovered, setIsHovered] = useState(false);
  const discountPercentage = Math.round(
    ((deal.original_price - deal.seasonal_price) / deal.original_price) * 100,
  );
  const imageUrl = deal.image?.image_url
    ? `https://bookholidayrental.com/${deal.image.image_url}`
    : "https://images.unsplash.com/photo-1613395877344-413f52510d5d?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixlib=rb-4.1.0&q=80&w=1080";

  return (
    <motion.div
      initial={{ opacity: 0, y: 30 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      transition={{ duration: 0.5, ease: "easeOut" }}
      onMouseEnter={() => setIsHovered(true)}
      onMouseLeave={() => setIsHovered(false)}
      className="group cursor-pointer"
      onClick={() => window.open(`/#/property/${deal.id}`, "_blank")}
    >
      {/* Image Container */}
      <div className="relative overflow-hidden rounded-2xl aspect-[4/3] mb-4">
        <motion.img
          src={imageUrl}
          alt={deal.title}
          className="w-full h-full object-cover"
          animate={{ scale: isHovered ? 1.08 : 1 }}
          transition={{ duration: 0.5, ease: "easeOut" }}
        />

        {/* Discount Badge */}
        <motion.div
          initial={{ opacity: 0, scale: 0.8 }}
          animate={{
            opacity: 1,
            scale: isHovered ? 1.05 : 1,
          }}
          transition={{ duration: 0.3 }}
          className="absolute top-3 right-3 bg-red-500/90 text-white px-3 py-1.5 rounded-lg font-medium text-sm shadow-lg flex items-center gap-1"
        >
          <TrendingDown size={14} />
          {discountPercentage}%
        </motion.div>
      </div>

      {/* Content */}
      <div className="space-y-2">
        <h3
          className="text-base font-medium text-[var(--deep-forest)] line-clamp-2 leading-snug"
          style={{ fontFamily: "var(--font-serif)" }}
        >
          {deal.title}
        </h3>

        {/* Price Section */}
        <div className="flex items-center gap-2">
          <span className="text-sm text-gray-500 line-through">
            ${parseFloat(deal.original_price).toFixed(0)}
          </span>
          <span className="text-lg font-medium text-[var(--deep-forest)]">
            ${parseFloat(deal.seasonal_price).toFixed(0)}
          </span>
        </div>
        <p className="text-xs text-gray-600">per night</p>
      </div>
    </motion.div>
  );
}

export default function DealsOffers() {
  const [offers, setOffers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState(null);

  useEffect(() => {
    const fetchSpecialOffers = async () => {
      try {
        setLoading(true);
        setError(null);

        // Fetch special offers from API with type=nz
        const response = await propertyAPI.getSpecialOffers("nz");

        // Handle different response structures from axios
        let properties = [];

        // Check if response.data is an array directly
        if (Array.isArray(response?.data)) {
          properties = response.data;
        }
        // Check if response.data has success and data properties
        else if (response?.data?.success && Array.isArray(response.data.data)) {
          properties = response.data.data;
        }

        if (properties && properties.length > 0) {
          setOffers(properties);
        }
      } catch (err) {
        console.error("Error fetching special offers:", err);
        setError("Failed to load special offers");
      } finally {
        setLoading(false);
      }
    };

    fetchSpecialOffers();
  }, []);

  return (
    <section className="py-32 px-6 lg:px-12 bg-white text-[var(--deep-forest)]">
      <div className="max-w-[1400px] mx-auto">
        {/* Section Header */}
        <motion.div
          initial={{ opacity: 0, y: 20 }}
          whileInView={{ opacity: 1, y: 0 }}
          viewport={{ once: true }}
          transition={{ duration: 0.6, ease: "easeOut" }}
          className="text-center mb-16"
        >
          <h2
            className="text-4xl md:text-5xl mb-4 font-light text-[var(--deep-forest)]"
            style={{ fontFamily: "var(--font-serif)" }}
          >
            Limited-Time Deals
          </h2>
          <p className="text-base text-gray-700 max-w-2xl mx-auto leading-relaxed font-light">
            Exclusive seasonal offerings on New Zealand's finest properties
          </p>
        </motion.div>

        {/* Loading State */}
        {loading && (
          <div className="flex justify-center items-center min-h-[300px]">
            <div className="text-center">
              <div className="inline-block animate-spin rounded-full h-10 w-10 border-b-2 border-[var(--muted-gold)]"></div>
              <p className="mt-4 text-gray-700 text-sm">
                Loading special offers...
              </p>
            </div>
          </div>
        )}

        {/* Error State */}
        {error && !loading && (
          <div className="text-center text-gray-700 p-12 text-sm">
            <p>{error}</p>
          </div>
        )}

        {/* Properties Grid */}
        {!loading && !error && offers.length > 0 && (
          <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 mb-12">
            {offers.map((offer) => (
              <DealCard key={offer.id} deal={offer} />
            ))}
          </div>
        )}

        {/* Empty State */}
        {!loading && !error && offers.length === 0 && (
          <div className="text-center p-12 text-gray-700 text-sm">
            <p>No special offers available at the moment</p>
          </div>
        )}

        {/* View All Link */}
        {!loading && offers.length > 0 && (
          <motion.div
            initial={{ opacity: 0 }}
            whileInView={{ opacity: 1 }}
            viewport={{ once: true }}
            transition={{ duration: 0.6, delay: 0.2 }}
            className="text-center"
          >
            <a
              href="/#/listings"
              className="inline-flex items-center gap-2 text-[var(--deep-forest)] font-light text-base group"
              style={{ fontFamily: "var(--font-serif)" }}
            >
              Explore All Properties
              <motion.span
                initial={{ x: 0 }}
                whileHover={{ x: 4 }}
                transition={{ duration: 0.3 }}
              >
                →
              </motion.span>
            </a>
          </motion.div>
        )}
      </div>
    </section>
  );
}
