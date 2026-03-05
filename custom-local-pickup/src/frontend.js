import metadata from "./block.json";
import { __ } from "@wordpress/i18n";
import { useEffect, useState } from "@wordpress/element";
import { CheckboxControl } from "@wordpress/components";
import DatePicker from "react-datepicker";
import moment from "moment";
import apiFetch from "@wordpress/api-fetch";

const { registerCheckoutBlock } = wc.blocksCheckout;

const generateTimeSlots = (date, start_time, end_time) => {
  const slots = [];
  const current_date_str = date;
  let current_time = new Date(`${current_date_str}T${start_time}`);

  while (current_time <= new Date(`${current_date_str}T${end_time}`)) {
    slots.push(current_time.toISOString());
    current_time.setMinutes(current_time.getMinutes() + 30);
  }

  return slots;
};

const Block = ({ checkoutExtensionData }) => {
  const [isSelected, setIsSelected] = useState(false);
  const [pickupLocations, setPickupLocations] = useState([]);
  const [selectedPickup, setSelectedPickup] = useState(null);
  const [availableDates, setAvailableDates] = useState([]);
  const [selectedDate, setSelectedDate] = useState(null);
  const [selectedTime, setSelectedTime] = useState("");
  const [timeSlots, setTimeSlots] = useState([]);
  const [bookedSlots, setBookedSlots] = useState([]);
  const { setExtensionData } = checkoutExtensionData;

  console.log(bookedSlots);

  useEffect(() => {
    // Fetch booked slots from API endpoint
    fetch("/wp-json/custom-local-pickup/v1/booked-slots/")
      .then((response) => response.json())
      .then((data) => {
        setBookedSlots(data);
      })
      .catch((error) => {
        console.error("Error fetching booked slots:", error);
      });
  }, []);

  useEffect(() => {
    // Fetch pickup locations
    apiFetch({ path: "/wp/v2/local_pickup" }).then((locations) => {
      setPickupLocations(
        locations.map((location) => ({
          label: location.title.rendered,
          value: location.id,
          details: {
            address: location.meta._local_pickup_address || "",
            city: location.meta._local_pickup_city || "",
            country: location.meta._local_pickup_country || "",
            mobile: location.meta._local_pickup_mobile || "",
            startTime: location.meta._local_pickup_start_time || "",
            endTime: location.meta._local_pickup_end_time || "",
            dateRange: location.meta._dates || "",
          },
        }))
      );
    });
  }, []);

  useEffect(() => {
    // Update available dates based on selected pickup location
    if (selectedPickup) {
      const selectedLocation = pickupLocations.find(
        (location) => location.value === selectedPickup
      );

      if (selectedLocation) {
        const { dateRange } = selectedLocation.details;

        if (dateRange) {
          const [start_date, end_date] = dateRange.split(" - ");
          const dates = [];
          let current_date = moment(start_date);

          while (current_date <= moment(end_date)) {
            dates.push(current_date.toDate());
            current_date.add(1, "days");
          }
          setAvailableDates(dates);
        }

        // Store selected pickup location
        setExtensionData(
          "custom-local-pickup",
          "selected_pickup_location",
          selectedPickup
        );
      }
    }
  }, [selectedPickup, setExtensionData, pickupLocations]);

  useEffect(() => {
    // Update extension data with selected date and time
    if (selectedDate && selectedTime) {
      setExtensionData("custom-local-pickup", "selected_pickup_datetime", {
        date: moment(selectedDate).format("YYYY-MM-DD"),
        time: selectedTime,
      });
    }
  }, [selectedDate, selectedTime, setExtensionData]);

  useEffect(() => {
    // Generate time slots based on selected date and pickup location
    if (selectedDate && selectedPickup) {
      const selectedLocation = pickupLocations.find(
        (location) => location.value === selectedPickup
      );

      if (selectedLocation) {
        const { startTime, endTime } = selectedLocation.details;
        const slots = generateTimeSlots(
          moment(selectedDate).format("YYYY-MM-DD"),
          startTime,
          endTime
        );

        // Filter out booked slots
        const filteredSlots = slots.filter((slot) => {
          const slotDate = moment(slot).format("YYYY-MM-DD");
          const slotTime = moment(slot).format("HH:mm");
          return !bookedSlots.find(
            (booked) => booked.date === slotDate && booked.time === slotTime
          );
        });

        setTimeSlots(filteredSlots);
      }
    }
  }, [selectedDate, selectedPickup, pickupLocations]);

  return (
    <div className="custom-local-pickup">
      {/* Checkbox to select pickup */}
      <CheckboxControl
        label={__("Are you picking up the order?", "custom-local-pickup")}
        onChange={setIsSelected}
        checked={isSelected}
      />
      {/* Pickup locations */}
      {isSelected && (
        <div className="pickup-locations">
          <fieldset>
            <legend>
              {__("Select a pickup location", "custom-local-pickup")}
            </legend>
            {pickupLocations.map((location) => (
              <div key={location.value} className="pickup-location">
                <input
                  type="radio"
                  id={`pickup-${location.value}`}
                  name="custom_local_pickup"
                  value={location.value}
                  checked={selectedPickup === location.value}
                  onChange={() => setSelectedPickup(location.value)}
                />
                <label htmlFor={`pickup-${location.value}`}>
                  <strong>{location.label}</strong>
                  <p>
                    Address: {location.details.address}
                    <br />
                    City: {location.details.city}, {location.details.country}
                    <br />
                    Mobile: {location.details.mobile}
                  </p>
                </label>
              </div>
            ))}
          </fieldset>
          {/* Pickup date selection */}
          {selectedPickup && availableDates.length > 0 && (
            <div className="pickup-dates">
              <label htmlFor="pickup_date">
                {__("Select Pickup Date:", "custom-local-pickup")}
              </label>
			  <div class="datepicker-container">
              <DatePicker
                selected={selectedDate}
                onChange={(date) => setSelectedDate(date)}
                includeDates={availableDates}
                dateFormat="yyyy-MM-dd"
                name="pickup_date"
              />
			  </div>
            </div>
          )}
          {/* Pickup time selection */}
          {selectedPickup && selectedDate && timeSlots.length > 0 && (
            <div className="pickup-times">
              <label htmlFor="pickup_time">
                {__("Select Pickup Time:", "custom-local-pickup")}
              </label>
			  <div class="select-container">
              <select
                name="pickup_time"
                id="pickup_time"
                value={selectedTime}
                onChange={(e) => setSelectedTime(e.target.value)}
              >
                <option value="">
                  {__("Select Time", "custom-local-pickup")}
                </option>
                {timeSlots.map((slot) => (
                  <option key={slot} value={moment(slot).format("HH:mm")}>
                    {moment(slot).format("HH:mm")}
                  </option>
                ))}
              </select>
			  </div>
            </div>
          )}
        </div>
      )}
    </div>
  );
};

const options = {
  metadata,
  component: Block,
};

registerCheckoutBlock(options);
