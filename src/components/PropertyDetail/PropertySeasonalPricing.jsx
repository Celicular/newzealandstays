import { motion } from "motion/react";
import { Calendar } from "lucide-react";
import { useCurrency } from "@/context/CurrencyContext";

export function PropertySeasonalPricing({ spring, summer, fall, winter }) {
  const { convertPrice, symbol } = useCurrency();

  const seasons = [
    {
      name: "Spring",
      price: spring,
      months: "Mar - May",
      color: "from-green-100/20 to-green-50/20",
    },
    {
      name: "Summer",
      price: summer,
      months: "Jun - Aug",
      color: "from-yellow-100/20 to-yellow-50/20",
    },
    {
      name: "Fall",
      price: fall,
      months: "Sep - Nov",
      color: "from-orange-100/20 to-orange-50/20",
    },
    {
      name: "Winter",
      price: winter,
      months: "Dec - Feb",
      color: "from-blue-100/20 to-blue-50/20",
    },
  ].filter((s) => s.price && s.price !== "0" && s.price !== 0);

  if (seasons.length === 0) return null;

  return (
    <motion.section
      initial={{ opacity: 0, y: 20 }}
      whileInView={{ opacity: 1, y: 0 }}
      viewport={{ once: true }}
      className="py-8 md:py-12 border-t border-border"
    >
      <div className="flex items-center gap-3 mb-8">
        <Calendar className="w-8 h-8 text-accent" />
        <h2 className="text-3xl md:text-4xl font-serif text-foreground">
          Seasonal Pricing
        </h2>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        {seasons.map((season, idx) => (
          <motion.div
            key={idx}
            initial={{ opacity: 0, scale: 0.95 }}
            whileInView={{ opacity: 1, scale: 1 }}
            viewport={{ once: true }}
            transition={{ delay: idx * 0.1 }}
            className={`bg-gradient-to-br ${season.color} dark:from-secondary/40 dark:to-secondary/20 rounded-2xl p-6 border border-border/50`}
          >
            <h3 className="text-lg font-serif font-bold text-foreground mb-1">
              {season.name}
            </h3>
            <p className="text-xs text-muted-foreground mb-4">
              {season.months}
            </p>
            <p className="text-3xl font-serif font-bold text-accent mb-2">
              {symbol}
              {Math.round(convertPrice(season.price)).toLocaleString()}
            </p>
            <p className="text-xs text-muted-foreground">per night</p>
          </motion.div>
        ))}
      </div>
    </motion.section>
  );
}
