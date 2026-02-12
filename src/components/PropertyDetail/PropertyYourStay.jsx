import { motion } from "motion/react";
import { Bed, Bath, Users, Clock } from "lucide-react";

export function PropertyYourStay({
  bedrooms,
  bathrooms,
  guests_max,
  checkInTime,
  checkOutTime,
}) {
  const amenities = [
    {
      icon: Bed,
      label: "Bedrooms",
      value: bedrooms || 0,
    },
    {
      icon: Bath,
      label: "Bathrooms",
      value: bathrooms || 0,
    },
    {
      icon: Users,
      label: "Guests",
      value: guests_max || 0,
    },
  ];

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      id="overview"
      className="py-8 md:py-12 border-t border-border"
    >
      <h2 className="text-3xl md:text-4xl font-serif text-foreground mb-8">
        Your Stay
      </h2>

      <div className="grid grid-cols-2 md:grid-cols-4 gap-4 md:gap-6">
        {amenities.map((item, idx) => {
          const Icon = item.icon;
          return (
            <motion.div
              key={idx}
              initial={{ opacity: 0, scale: 0.95 }}
              whileInView={{ opacity: 1, scale: 1 }}
              viewport={{ once: true }}
              transition={{ delay: idx * 0.1 }}
              className="bg-secondary dark:bg-secondary/50 rounded-2xl p-6 text-center"
            >
              <Icon className="w-8 h-8 text-accent mx-auto mb-3" />
              <p className="text-2xl md:text-3xl font-serif font-bold text-foreground mb-1">
                {item.value}
              </p>
              <p className="text-sm text-muted-foreground">{item.label}</p>
            </motion.div>
          );
        })}

        {/* Check-in Time */}
        {checkInTime && (
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: 0.3 }}
            className="bg-secondary dark:bg-secondary/50 rounded-2xl p-6 text-center"
          >
            <Clock className="w-8 h-8 text-accent mx-auto mb-3" />
            <p className="text-lg md:text-xl font-serif font-bold text-foreground mb-1">
              {checkInTime.substring(0, 5)}
            </p>
            <p className="text-sm text-muted-foreground">Check-in</p>
          </motion.div>
        )}

        {/* Check-out Time */}
        {checkOutTime && (
          <motion.div
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: 0.4 }}
            className="bg-secondary dark:bg-secondary/50 rounded-2xl p-6 text-center"
          >
            <Clock className="w-8 h-8 text-accent mx-auto mb-3" />
            <p className="text-lg md:text-xl font-serif font-bold text-foreground mb-1">
              {checkOutTime.substring(0, 5)}
            </p>
            <p className="text-sm text-muted-foreground">Check-out</p>
          </motion.div>
        )}
      </div>
    </motion.section>
  );
}
