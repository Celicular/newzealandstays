import { motion } from "framer-motion";
import { Heart, Globe, Lock, Users, MapPin, HomeIcon, Zap, Shield } from "lucide-react";
import Navbar from "../components/Navbar";
import Footer from "../components/Footer";

export default function AboutUsPage() {
  return (
    <div className="bg-white">
      <Navbar isTransparent={false} />

      {/* Hero Section with Background Image */}
      <section className="relative pt-32 pb-20 overflow-hidden">
        <div
          className="absolute inset-0 bg-cover bg-center bg-no-repeat"
          style={{
            backgroundImage:
              "url('https://images.unsplash.com/photo-1469854523086-cc02fe5d8800?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w3Nzg4Nzd8MHwxfHNlYXJjaHwxfHxuZXclMjB6ZWFsYW5kJTIwbGFrZXxlbnwxfHx8fDE3NzA3MzkxOTh8MA&ixlib=rb-4.1.0&q=80&w=1200')",
            opacity: 0.15,
          }}
        />
        <div className="relative max-w-5xl mx-auto px-6 lg:px-12 text-center">
          <motion.div
            initial={{ opacity: 0, y: 30 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.8 }}
          >
            <motion.div
              className="inline-block px-4 py-2 bg-[var(--muted-gold)]/20 rounded-full mb-6"
              initial={{ scale: 0.8 }}
              animate={{ scale: 1 }}
            >
              <p className="text-[var(--deep-forest)] font-semibold text-sm tracking-wider">
                OUR STORY
              </p>
            </motion.div>
            <h1
              className="text-6xl md:text-7xl mb-6 font-bold"
              style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
            >
              Discover New Zealand<br />Your Way
            </h1>
            <p className="text-xl text-gray-700 leading-relaxed max-w-3xl mx-auto">
              We're revolutionizing how travelers find authentic holiday homes and how hosts share their slice of Aotearoa
            </p>
          </motion.div>
        </div>
      </section>

      {/* Mission Section - Visual Split */}
      <section className="py-24 px-6 lg:px-12 bg-white">
        <div className="max-w-6xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-16 items-center">
            <motion.div
              initial={{ opacity: 0, x: -40 }}
              whileInView={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.7 }}
              viewport={{ once: true }}
            >
              <h2
                className="text-4xl md:text-5xl mb-8 font-bold"
                style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
              >
                Our Mission
              </h2>
              <p className="text-lg text-gray-700 leading-relaxed mb-6">
                New Zealand Rentals is dedicated to revolutionizing how travelers discover and book
                vacation rental properties across Aotearoa. We connect guests with carefully curated
                holiday homes while providing property owners with fair, transparent hosting.
              </p>
              <p className="text-lg text-gray-700 leading-relaxed">
                Every trip should feel special. Whether it's a beach getaway in the Bay of Islands, a
                mountain retreat in Queenstown, or a city adventure in Wellington, we're your trusted
                partner in creating unforgettable New Zealand experiences.
              </p>
            </motion.div>

            <motion.div
              initial={{ opacity: 0, x: 40 }}
              whileInView={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.7 }}
              viewport={{ once: true }}
              className="relative h-96 rounded-2xl overflow-hidden shadow-2xl"
            >
              <img
                src="https://images.pexels.com/photos/29014723/pexels-photo-29014723.jpeg?auto=compress&cs=tinysrgb&fit=max&fm=jpg&q=80&w=800"
                alt="New Zealand landscape"
                className="w-full h-full object-cover"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-[var(--deep-forest)]/30 to-transparent" />
            </motion.div>
          </div>
        </div>
      </section>

      {/* What Makes Us Different - Interactive Cards */}
      <section className="py-24 px-6 lg:px-12 bg-gradient-to-br from-[var(--alpine-mist)]/5 to-transparent">
        <div className="max-w-6xl mx-auto">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6 }}
            viewport={{ once: true }}
            className="text-center mb-16"
          >
            <h2
              className="text-5xl font-bold mb-4"
              style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
            >
              Why We're Different
            </h2>
            <p className="text-xl text-gray-700 max-w-2xl mx-auto">
              Built by travelers, for travelers who demand authenticity and transparency
            </p>
          </motion.div>

          <div className="grid md:grid-cols-3 gap-8">
            {[
              {
                icon: Heart,
                title: "Curated with Care",
                description:
                  "Every property is hand-picked and verified. No shortcuts, just quality homes that inspire.",
                color: "#C74B4B",
              },
              {
                icon: Shield,
                title: "100% Transparent",
                description:
                  "No hidden fees. Clear pricing, honest reviews, and information you can trust from day one.",
                color: "#2C5F4F",
              },
              {
                icon: Zap,
                title: "Real Support",
                description:
                  "Our team genuinely cares. We're here before, during, and after your booking, always.",
                color: "#BFA76A",
              },
            ].map((item, idx) => (
              <motion.div
                key={idx}
                initial={{ opacity: 0, y: 30 }}
                whileInView={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.6, delay: idx * 0.15 }}
                viewport={{ once: true }}
                whileHover={{ y: -8 }}
                className="group bg-white rounded-2xl p-8 shadow-lg hover:shadow-2xl transition-all duration-300 border border-gray-100"
              >
                <div
                  className="w-14 h-14 rounded-xl flex items-center justify-center mb-6 group-hover:scale-110 transition-transform"
                  style={{ backgroundColor: item.color + "20" }}
                >
                  <item.icon size={28} style={{ color: item.color }} />
                </div>
                <h3 className="text-2xl font-bold mb-3 text-gray-900">
                  {item.title}
                </h3>
                <p className="text-gray-700 leading-relaxed">{item.description}</p>
              </motion.div>
            ))}
          </div>
        </div>
      </section>

      {/* Trust & Reliability Section - Image on left */}
      <section className="py-24 px-6 lg:px-12">
        <div className="max-w-6xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-16 items-center">
            <motion.div
              initial={{ opacity: 0, x: -40 }}
              whileInView={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.7 }}
              viewport={{ once: true }}
              className="relative h-96 rounded-2xl overflow-hidden shadow-2xl order-2 lg:order-1"
            >
              <img
                src="https://images.unsplash.com/photo-1506905925346-21bda4d32df4?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=800"
                alt="Mountain landscape"
                className="w-full h-full object-cover"
              />
              <div className="absolute inset-0 bg-gradient-to-r from-[var(--deep-forest)]/20 to-transparent" />
            </motion.div>

            <motion.div
              initial={{ opacity: 0, x: 40 }}
              whileInView={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.7 }}
              viewport={{ once: true }}
              className="order-1 lg:order-2"
            >
              <h2
                className="text-4xl md:text-5xl mb-8 font-bold"
                style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
              >
                Built on Trust
              </h2>
              <p className="text-lg text-gray-700 leading-relaxed mb-6">
                Trustworthiness is our core priority. Every property undergoes thorough vetting to
                ensure high standards and truthful information. Costs are transparent, details are
                precise, and our presentation is professional.
              </p>
              <p className="text-lg text-gray-700 leading-relaxed mb-8">
                Whether you're a traveler seeking peace of mind or a host wanting fair treatment, our
                platform delivers the reliability and transparency that matter most.
              </p>
              <div className="space-y-4">
                {[
                  "Hand-verified every property",
                  "Clear, honest pricing displayed upfront",
                  "Professional property photographs",
                  "Real guest reviews you can trust",
                ].map((item, idx) => (
                  <motion.div
                    key={idx}
                    initial={{ opacity: 0, x: -20 }}
                    whileInView={{ opacity: 1, x: 0 }}
                    transition={{ delay: idx * 0.1 }}
                    viewport={{ once: true }}
                    className="flex items-center gap-3"
                  >
                    <div
                      className="w-6 h-6 rounded-full flex items-center justify-center flex-shrink-0"
                      style={{ backgroundColor: "var(--muted-gold)" }}
                    >
                      <span className="text-white text-sm font-bold">✓</span>
                    </div>
                    <p className="text-gray-700">{item}</p>
                  </motion.div>
                ))}
              </div>
            </motion.div>
          </div>
        </div>
      </section>

      {/* Property Types - Beautiful Grid with Images */}
      <section className="py-24 px-6 lg:px-12 bg-gradient-to-br from-[var(--alpine-mist)]/10 to-transparent">
        <div className="max-w-6xl mx-auto">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6 }}
            viewport={{ once: true }}
            className="text-center mb-16"
          >
            <h2
              className="text-5xl font-bold mb-4"
              style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
            >
              Stays for Every Adventure
            </h2>
            <p className="text-xl text-gray-700 max-w-2xl mx-auto">
              From beachfront escapes to mountain hideaways, find your perfect New Zealand home
            </p>
          </motion.div>

          <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
            {[
              {
                title: "Beachfront Properties",
                image:
                  "https://images.unsplash.com/photo-1507525428034-b723cf961d3e?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=600",
                location: "Bay of Islands, Coromandel",
              },
              {
                title: "Mountain Retreats",
                image:
                  "https://images.unsplash.com/photo-1506905925346-21bda4d32df4?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=600",
                location: "Queenstown, Wanaka",
              },
              {
                title: "City Apartments",
                image:
                  "https://images.unsplash.com/photo-1449824913935-59a10b8d2000?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=600",
                location: "Wellington, Auckland",
              },
              {
                title: "Family Homes",
                image:
                  "https://images.unsplash.com/photo-1564013799919-ab600027ffc6?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=600",
                location: "Throughout NZ",
              },
              {
                title: "Luxury Escapes",
                image:
                  "https://images.unsplash.com/photo-1513694203232-719a3680fbaf?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=600",
                location: "Premium locations",
              },
              {
                title: "Rural Retreats",
                image:
                  "https://images.unsplash.com/photo-1500382017468-7049fbd0c72f?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=600",
                location: "Countryside NZ",
              },
            ].map((property, idx) => (
              <motion.div
                key={idx}
                initial={{ opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.5, delay: idx * 0.08 }}
                viewport={{ once: true }}
                whileHover={{ y: -10 }}
                className="group relative h-72 rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all cursor-pointer"
              >
                <img
                  src={property.image}
                  alt={property.title}
                  className="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                />
                <div className="absolute inset-0 bg-gradient-to-t from-[var(--deep-forest)]/80 via-transparent to-transparent" />
                <div className="absolute bottom-0 left-0 right-0 p-6 text-white">
                  <h3
                    className="text-xl font-bold mb-2"
                    style={{ fontFamily: "var(--font-serif)" }}
                  >
                    {property.title}
                  </h3>
                  <p className="text-sm text-white/80">{property.location}</p>
                </div>
              </motion.div>
            ))}
          </div>
        </div>
      </section>

      {/* For Hosts - Image on right */}
      <section className="py-24 px-6 lg:px-12 bg-white">
        <div className="max-w-6xl mx-auto">
          <div className="grid lg:grid-cols-2 gap-16 items-center">
            <motion.div
              initial={{ opacity: 0, x: -40 }}
              whileInView={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.7 }}
              viewport={{ once: true }}
            >
              <h2
                className="text-4xl md:text-5xl mb-8 font-bold"
                style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
              >
                Hosting Made Fair
              </h2>
              <p className="text-lg text-gray-700 leading-relaxed mb-6">
                At New Zealand Rentals, property owners deserve better. Our subscription model means
                you keep 100% of your rental income—no surprise commissions eating into your earnings.
              </p>
              <p className="text-lg text-gray-700 leading-relaxed mb-8">
                Whether managing one beautiful holiday home or a portfolio of properties, you get
                stable costs, complete revenue control, and a platform expertly designed to showcase
                your New Zealand properties to the right guests.
              </p>

              <div className="bg-[var(--warm-sand)]/10 p-8 rounded-xl border-l-4" style={{ borderColor: "var(--muted-gold)" }}>
                <p className="text-lg font-semibold text-gray-900 mb-4">
                  "We're more than a booking site. We're your partner for growth."
                </p>
                <p className="text-gray-700">
                  Zero transaction fees. Zero hidden commissions. Just fair, transparent income from
                  your property.
                </p>
              </div>
            </motion.div>

            <motion.div
              initial={{ opacity: 0, x: 40 }}
              whileInView={{ opacity: 1, x: 0 }}
              transition={{ duration: 0.7 }}
              viewport={{ once: true }}
              className="relative h-96 rounded-2xl overflow-hidden shadow-2xl"
            >
              <img
                src="https://images.unsplash.com/photo-1481627834876-b7833e8f5570?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&q=80&w=800"
                alt="Host with property"
                className="w-full h-full object-cover"
              />
              <div className="absolute inset-0 bg-gradient-to-t from-[var(--deep-forest)]/30 to-transparent" />
            </motion.div>
          </div>
        </div>
      </section>

      {/* Why Choose Us */}
      <section className="py-20 px-6 lg:px-12">
        <div className="max-w-5xl mx-auto">
          <motion.h2
            initial={{ opacity: 0 }}
            whileInView={{ opacity: 1 }}
            transition={{ duration: 0.6 }}
            viewport={{ once: true }}
            className="text-4xl text-center mb-16"
            style={{ fontFamily: "var(--font-serif)" }}
          >
            Why Choose New Zealand Rentals
          </motion.h2>

          <div className="grid md:grid-cols-2 gap-6">
            {[
              "New Zealand-Focused Network",
              "Hand-Selected Premium Properties",
              "Transparent Pricing, Always",
              "Guest-Centric Booking Process",
              "Fair Commission Model",
              "Real Support & Expertise",
            ].map((reason, idx) => (
              <motion.div
                key={idx}
                initial={{ opacity: 0, x: -20 }}
                whileInView={{ opacity: 1, x: 0 }}
                transition={{ duration: 0.5, delay: idx * 0.05 }}
                viewport={{ once: true }}
                className="flex items-center gap-4 p-4 bg-gray-50 rounded-lg"
              >
                <div
                  className="w-8 h-8 rounded-full flex items-center justify-center flex-shrink-0"
                  style={{ backgroundColor: "var(--deep-forest)" }}
                >
                  <span className="text-white font-semibold">✓</span>
                </div>
                <p className="text-lg text-gray-900">{reason}</p>
              </motion.div>
            ))}
          </div>
        </div>
      </section>

      {/* Final CTA */}
      <section className="py-20 px-6 lg:px-12 bg-gradient-to-br from-[var(--deep-forest)] to-[var(--alpine-mist)]">
        <div className="max-w-4xl mx-auto text-center text-white">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6 }}
            viewport={{ once: true }}
          >
            <h2
              className="text-4xl mb-6"
              style={{ fontFamily: "var(--font-serif)" }}
            >
              Ready to Discover Your Perfect New Zealand Stay?
            </h2>
            <p className="text-lg mb-8 opacity-90">
              Join thousands of travelers finding their ideal New Zealand vacation rentals.
            </p>
            <a
              href="/#/listings"
              className="inline-block px-8 py-4 bg-white text-[var(--deep-forest)] font-semibold rounded-lg hover:shadow-xl transition-shadow"
            >
              Explore Properties
            </a>
          </motion.div>
        </div>
      </section>

      <Footer />
    </div>
  );
}
