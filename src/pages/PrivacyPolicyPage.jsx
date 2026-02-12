import { motion } from "framer-motion";
import Navbar from "../components/Navbar";
import Footer from "../components/Footer";

export default function PrivacyPolicyPage() {
  const sections = [
    {
      title: "Introduction",
      content:
        "New Zealand Stays ('we,' 'our,' or 'us') values your privacy and is dedicated to protecting your personal information. This Privacy Policy describes how we collect, use, store, and protect information when you visit and use our website and services across Aotearoa.",
    },
    {
      title: "1. Information We Collect",
      content: `We collect information to enable us to provide and enhance our holiday rental services for both travelers and property hosts.

Personal Information: You provide this when you create an account, make a booking, list a property, contact support, or subscribe to updates. This includes your name, email, phone number, billing details, property information, and communication preferences.

Automatically Collected Information: When visiting our site, we automatically collect your IP address, browser type, device information, pages viewed, browsing behavior, date/time of access, and use cookies and tracking technologies.`,
    },
    {
      title: "2. How We Use Your Information",
      content: `We use your information to:
- Provide, operate, and maintain our platform
- Process bookings, subscriptions, and inquiries
- Connect travelers with property hosts
- Communicate important updates, confirmations, and support
- Improve website functionality and user experience
- Ensure security, prevent fraud, and comply with legal obligations
- Send marketing communications (only where permitted or consented)`,
    },
    {
      title: "3. Sharing of Information",
      content: `We do not sell or rent personal data. We share information only when necessary with:
- Hosts or travelers to enable booking and communication
- Service providers such as payment gateways and hosting providers
- Law enforcement if required by law or regulation
- In business transfers with appropriate safeguards

All third parties are obligated to protect your data and use it only for authorized purposes.`,
    },
    {
      title: "4. Cookies and Tracking Technologies",
      content: `We use cookies and similar technologies to enable essential website functionality, analyze traffic, and personalize your experience. You can manage or disable cookies through your browser settings. Disabling cookies may impact certain functionalities.`,
    },
    {
      title: "5. Data Security",
      content: `We use reasonable technical and organizational measures to protect your information from unauthorized access, loss, misuse, or alteration. Although no online platform is completely secure, we continually update our security practices. Your data is encrypted during transmission and storage.`,
    },
    {
      title: "6. Data Retention",
      content: `We retain personal information only as long as necessary to carry out the purposes described in this policy, comply with legal requirements, and settle disputes. Once data is no longer needed, it is securely deleted or anonymized.`,
    },
    {
      title: "7. Your Rights and Choices",
      content: `Depending on your location, you have the right to:
- Access the personal data we hold about you
- Request correction of inaccurate data
- Request deletion of your personal data
- Object to or restrict certain processing activities
- Withdraw consent for marketing communications

To exercise your rights, please contact us at privacy@newzealandstays.com`,
    },
    {
      title: "8. International Data Transfers",
      content: `As an international holiday rental platform, your data may be processed in other countries. We guarantee that we have implemented adequate measures to protect your data in accordance with applicable privacy laws and international standards.`,
    },
    {
      title: "9. Third-Party Links",
      content: `Our website may provide links to third-party websites or services. We do not control their privacy policies or practices. We recommend that you review their policies before providing any personal information.`,
    },
    {
      title: "10. Children's Privacy",
      content: `New Zealand Stays does not knowingly collect personal information from children under age 13. If we learn that we have collected such information, we will delete it promptly and notify parents or guardians as required by law.`,
    },
    {
      title: "11. Changes to This Privacy Policy",
      content: `We may change this Privacy Policy from time to time to reflect changes in our services, applicable laws, and business practices. Any changes will be posted with a new 'Last Updated' date. Continued use of the site constitutes acceptance of the updated policy.`,
    },
    {
      title: "12. Contact Us",
      content: `If you have any questions, concerns, or requests regarding this Privacy Policy or your personal information, please contact us at:

Email: privacy@newzealandstays.com
Website: www.newzealandstays.com

We are committed to addressing your concerns promptly and ensuring your data is handled with care.`,
    },
  ];

  return (
    <div className="bg-white">
      <Navbar isTransparent={false} />

      {/* Hero Section */}
      <section className="pt-32 pb-16 px-6 lg:px-12 bg-gradient-to-br from-[var(--alpine-mist)]/10 to-transparent">
        <div className="max-w-4xl mx-auto text-center">
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.6 }}
          >
            <h1
              className="text-5xl md:text-6xl mb-6 font-bold"
              style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
            >
              Privacy Policy
            </h1>
            <p className="text-xl text-gray-700">
              We are committed to protecting your privacy and being transparent about how we handle your data
            </p>
            <p className="text-sm text-gray-600 mt-4">
              Last Updated: February 2026
            </p>
          </motion.div>
        </div>
      </section>

      {/* Content */}
      <section className="py-24 px-6 lg:px-12">
        <div className="max-w-4xl mx-auto">
          {/* Intro Box */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.5 }}
            viewport={{ once: true }}
            className="mb-16 p-8 bg-[var(--deep-forest)]/5 rounded-xl border-l-4 border-[var(--deep-forest)]"
          >
            <p className="text-lg text-gray-800 leading-relaxed">
              By visiting and using New Zealand Stays, you agree to the terms of this Privacy Policy. Your
              privacy is important to us, and we are dedicated to protecting your personal information. This
              policy describes how we collect, use, store, and protect information when you use our website
              and services.
            </p>
          </motion.div>

          {/* Sections */}
          <div className="space-y-12">
            {sections.map((section, idx) => (
              <motion.div
                key={idx}
                initial={{ opacity: 0, y: 20 }}
                whileInView={{ opacity: 1, y: 0 }}
                transition={{ duration: 0.5 }}
                viewport={{ once: true }}
                className="border-l-4 border-[var(--muted-gold)] pl-8 py-6"
              >
                <h2
                  className="text-2xl font-bold mb-4"
                  style={{ fontFamily: "var(--font-serif)", color: "var(--deep-forest)" }}
                >
                  {section.title}
                </h2>
                <p className="text-gray-700 leading-relaxed whitespace-pre-line text-lg">
                  {section.content}
                </p>
              </motion.div>
            ))}
          </div>

          {/* Final Statement */}
          <motion.div
            initial={{ opacity: 0, y: 20 }}
            whileInView={{ opacity: 1, y: 0 }}
            transition={{ duration: 0.5 }}
            viewport={{ once: true }}
            className="bg-[var(--warm-sand)]/10 p-8 rounded-xl border border-[var(--muted-gold)]/30 mt-16"
          >
            <p className="text-gray-800 text-center leading-relaxed text-lg">
              Your privacy is important to us. Thank you for trusting New Zealand Stays with your
              information. If you have any concerns or questions, please reach out to us at{" "}
              <a href="mailto:privacy@newzealandstays.com" className="text-[var(--deep-forest)] font-semibold hover:underline">
                privacy@newzealandstays.com
              </a>
            </p>
          </motion.div>
        </div>
      </section>

      <Footer />
    </div>
  );
}
