import { motion } from "motion/react";
import { Star, MapPin, Bed, Bath, Users } from "lucide-react";
import { useCurrency } from "@/context/CurrencyContext";

export function SimilarProperties({ properties, onPropertyClick }) {
  const { symbol, convertPrice } = useCurrency();

  if (!properties || properties.length === 0) return null;

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Similar Properties
      </h2>

      <div className="grid grid-cols-1 md:grid-cols-2 gap-6">
        {properties.map((property, idx) => {
          const image = property.image
            ? `https://bookholidayrental.com/${property.image}`
            : "https://via.placeholder.com/400x300";
          const convertedPrice = Math.round(
            convertPrice(property.base_price || 0),
          );

          return (
            <motion.div
              key={property.id}
              initial={{ opacity: 0, scale: 0.95 }}
              whileInView={{ opacity: 1, scale: 1 }}
              whileHover={{ y: -6 }}
              viewport={{ once: true }}
              transition={{ delay: idx * 0.1 }}
              onClick={() => onPropertyClick(property.id)}
              className="group cursor-pointer rounded-2xl bg-gradient-to-br from-secondary to-secondary/50 dark:from-secondary/50 dark:to-secondary/30 border border-border/50 hover:border-accent/50 hover:shadow-lg dark:hover:shadow-accent/10 transition-all overflow-hidden flex flex-col h-full"
            >
              {/* Image */}
              <div className="relative overflow-hidden h-48 rounded-t-2xl">
                <img
                  src={image}
                  alt={property.title}
                  className="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                />
                <div className="absolute top-3 right-3 bg-background/90 dark:bg-background/80 backdrop-blur-sm px-3 py-1.5 rounded-full flex items-center gap-1 shadow-sm">
                  <Star className="w-4 h-4 fill-accent text-accent" />
                  <span className="text-xs font-semibold text-foreground">
                    {property.avg_rating > 0
                      ? property.avg_rating.toFixed(1)
                      : "N/A"}
                  </span>
                </div>
              </div>

              {/* Content */}
              <div className="p-5 flex flex-col flex-1 gap-3">
                {/* Title */}
                <h3 className="text-base font-serif text-foreground font-semibold line-clamp-2 group-hover:text-accent transition-colors">
                  {property.title}
                </h3>

                {/* Location */}
                <div className="flex items-center gap-1 text-muted-foreground text-sm">
                  <MapPin className="w-4 h-4 flex-shrink-0" />
                  <span className="truncate">{property.location_city}</span>
                </div>

                {/* Room Details */}
                <div className="flex gap-3 text-xs text-muted-foreground flex-wrap py-2 border-t border-b border-border/30">
                  {property.bedrooms > 0 && (
                    <div className="flex items-center gap-1">
                      <Bed className="w-3.5 h-3.5" />
                      <span>
                        {property.bedrooms} Bed
                        {property.bedrooms !== 1 ? "s" : ""}
                      </span>
                    </div>
                  )}
                  {property.bathrooms > 0 && (
                    <div className="flex items-center gap-1">
                      <Bath className="w-3.5 h-3.5" />
                      <span>
                        {property.bathrooms} Bath
                        {property.bathrooms !== 1 ? "s" : ""}
                      </span>
                    </div>
                  )}
                  {property.guests_max > 0 && (
                    <div className="flex items-center gap-1">
                      <Users className="w-3.5 h-3.5" />
                      <span>
                        {property.guests_max} Guest
                        {property.guests_max !== 1 ? "s" : ""}
                      </span>
                    </div>
                  )}
                </div>

                {/* Price */}
                <div className="mt-auto pt-3">
                  <p className="text-lg font-serif font-bold text-foreground">
                    {symbol}
                    {convertedPrice.toLocaleString()}
                    <span className="text-sm text-muted-foreground font-normal">
                      /night
                    </span>
                  </p>
                </div>
              </div>
            </motion.div>
          );
        })}
      </div>
    </motion.section>
  );
}
