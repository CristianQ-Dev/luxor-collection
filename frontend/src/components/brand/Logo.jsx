export default function Logo({ size = 64, className = "" }) {
  const aspectRatio = 655 / 272
  const width = Math.round(size * aspectRatio)

  return (
    <img
      src="/images/logo.png"
      alt="Luxor Collection"
      width={width}
      height={size}
      className={className}
      style={{
        maxWidth: "none",
        objectFit: "contain",
      }}
    />
  )
}
