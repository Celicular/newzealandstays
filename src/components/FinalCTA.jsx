import { motion } from "framer-motion";

export default function FinalCTA() {
  return (
    <section className="relative py-48 px-6 lg:px-12 overflow-hidden">
      {/* Background Image */}
      <div className="absolute inset-0 z-0">
        <img
          src="https://images.unsplash.com/photo-1688660943044-ad12f7265d2d?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxsYWtlJTIwdGVrYXBvJTIwbmV3JTIwemVhbGFuZHxlbnwxfHx8fDE3NzA3MzkxOTh8MA&ixlib=rb-4.1.0&q=80&w=1080"
          alt="New Zealand landscape at dusk"
          className="w-full h-full object-cover"
        />
        <div className="absolute inset-0 bg-[var(--deep-forest)] opacity-80"></div>
      </div>

      {/* Content */}
      <motion.div
        initial={{ opacity: 0, y: 30 }}
        whileInView={{ opacity: 1, y: 0 }}
        viewport={{ once: true }}
        transition={{ duration: 0.7, ease: "easeOut" }}
        className="relative z-10 text-center max-w-3xl mx-auto"
      >
        <h2
          className="text-5xl md:text-6xl text-[var(--alpine-mist)] mb-8 leading-tight"
          style={{ fontFamily: "var(--font-serif)" }}
        >
          Your New Zealand Retreat Awaits
        </h2>
        <p className="text-lg text-[var(--alpine-mist)] opacity-90 mb-12 leading-relaxed">
          Begin your journey to privacy, calm, and natural elegance.
        </p>
        <motion.button
          whileHover={{ scale: 1.05 }}
          whileTap={{ scale: 0.98 }}
          transition={{ duration: 0.2 }}
          className="bg-[var(--muted-gold)] text-[var(--deep-forest)] px-12 py-5 rounded-full font-medium text-lg tracking-wide shadow-2xl hover:shadow-[0_0_30px_rgba(191,167,106,0.4)] transition-all duration-300"
        >
          Begin Your Stay
        </motion.button>
      </motion.div>
    </section>
  );
}
