import { motion } from "framer-motion";
import { Shield, Heart, Users, Award } from "lucide-react";

export default function BrandStory() {
  return (
    <section
      id="story"
      className="py-32 px-6 lg:px-12 bg-[var(--warm-sand)] dark:bg-[var(--deep-forest)] text-[var(--deep-forest)] dark:text-[var(--alpine-mist)]"
    >
      <div className="max-w-[1400px] mx-auto">
        <div className="grid grid-cols-1 lg:grid-cols-2 gap-16 lg:gap-24 items-center">
          {/* Image */}
          <motion.div
            initial={{ opacity: 0, x: -30 }}
            whileInView={{ opacity: 1, x: 0 }}
            viewport={{ once: true }}
            transition={{ duration: 0.7, ease: "easeOut" }}
            className="order-2 lg:order-1"
          >
            <div className="relative overflow-hidden rounded-[1.75rem] aspect-[4/3]">
              <img
                src="https://images.unsplash.com/photo-1608619485325-1b9b10b15101?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxuZXclMjB6ZWFsYW5kJTIwbHV4dXJ5JTIwbG9kZ2UlMjBpbnRlcmlvcnxlbnwxfHx8fDE3NzA3MzkxOTZ8MA&ixlib=rb-4.1.0&q=80&w=1080"
                alt="Luxury lodge interior"
                className="w-full h-full object-cover"
              />
            </div>
          </motion.div>

          {/* Content */}
          <motion.div
            initial={{ opacity: 0, x: 30 }}
            whileInView={{ opacity: 1, x: 0 }}
            viewport={{ once: true }}
            transition={{ duration: 0.7, ease: "easeOut" }}
            className="order-1 lg:order-2 space-y-8"
          >
            <h2
              className="text-4xl md:text-5xl leading-tight"
              style={{ fontFamily: "var(--font-serif)" }}
            >
              Rooted in New Zealand.
              <br />
              Built on Trust.
            </h2>

            <p className="text-lg opacity-80 leading-relaxed">
              For over a decade, we've cultivated relationships with New
              Zealand's finest properties — lodges that honor the land, respect
              local communities, and offer genuine hospitality without pretense.
            </p>

            <p className="text-lg opacity-80 leading-relaxed">
              Every stay is hand-verified. Every partner shares our values of
              sustainability, quality, and authenticity. We believe in fewer,
              better choices — and in giving you the confidence to travel with
              intention.
            </p>

            {/* Metrics */}
            <div className="grid grid-cols-2 gap-8 pt-8">
              <div className="space-y-2">
                <div className="flex items-center space-x-3">
                  <Shield size={24} className="text-[var(--muted-gold)]" />
                  <h4 className="text-2xl font-light">100%</h4>
                </div>
                <p className="text-sm opacity-70">Hand-verified stays</p>
              </div>
              <div className="space-y-2">
                <div className="flex items-center space-x-3">
                  <Heart size={24} className="text-[var(--muted-gold)]" />
                  <h4 className="text-2xl font-light">98%</h4>
                </div>
                <p className="text-sm opacity-70">Guest satisfaction</p>
              </div>
              <div className="space-y-2">
                <div className="flex items-center space-x-3">
                  <Users size={24} className="text-[var(--muted-gold)]" />
                  <h4 className="text-2xl font-light">Local</h4>
                </div>
                <p className="text-sm opacity-70">Partnerships only</p>
              </div>
              <div className="space-y-2">
                <div className="flex items-center space-x-3">
                  <Award size={24} className="text-[var(--muted-gold)]" />
                  <h4 className="text-2xl font-light">10+</h4>
                </div>
                <p className="text-sm opacity-70">Years of experience</p>
              </div>
            </div>
          </motion.div>
        </div>
      </div>
    </section>
  );
}
