/**
 * Sub-services are now dynamic — each service defines its own list of {name, price} items.
 * The service price is the sum of its sub-services' prices.
 */

/**
 * Get all sub-services for a service (the full list defined by the admin).
 */
export const getSubServices = (service) => {
  if (!service?.sub_services || !Array.isArray(service.sub_services)) return []
  return service.sub_services.map(item => ({
    name: item.name || '',
    price: Number(item.price || 0),
  }))
}

/**
 * Get selected sub-services from an order's selected_sub_services array,
 * matched against the service's available sub-services by name.
 */
export const getSelectedSubServices = (service, selectedNames = []) => {
  const available = getSubServices(service)
  const selected = new Set(
    selectedNames.map(item => typeof item === 'string' ? item : (item?.name || ''))
  )
  return available.filter(item => selected.has(item.name))
}

/**
 * Sum the prices of an array of sub-service items.
 */
export const sumSubServices = (items = []) =>
  items.reduce((total, item) => total + Number(item.price || 0), 0)

/**
 * Calculate the auto-price of a service (sum of its sub-services).
 */
export const calcServicePrice = (subServices = []) =>
  sumSubServices(subServices)
