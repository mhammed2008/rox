# 3D Wheel Animation Overlay System

## Goal
Implement a mathematical wheel overlay system that places 2D spinning wheel images on top of the 3D car sequence. Because the perspective changes drastically during the drift, we will build an interpolation engine and a Debug Calibration UI so the user can perfectly align the wheels for each frame.

## Proposed Changes

### `Welcome.vue`

1. **State Management & Data Structure**
   - Create a `wheelCalibrationData` object storing coordinates for the specific frames we encounter during left/right drifts (`0, 20, 40, 60, 80, 100, 120, 300, 320, 340`).
   - Store properties for both `front` and `rear` wheels: `x`, `y`, `size`, `skewX`, `skewY`.
   - Add a `wheelSpinRotation` counter that increments based on the drift velocity.
   - Add a `showWheelDebug` flag to toggle the calibration interface.

2. **Interpolation Logic**
   - Write a `computed` property `currentWheelStyles` that takes the real-time `driftAngle.value`.
   - It will find the two closest calibrated frames (e.g., if angle is `110`, it interpolates exactly halfway between `120`'s coordinates and `100`'s coordinates).
   - This ensures the wheels stay perfectly glued to the car even between the 20-degree frames.

3. **DOM Elements (The Wheels)**
   - Inside the car's container, overlay two `<img>` tags pointing to `cars[activeCarIndex].wheel`.
   - Apply dynamic CSS `transform` combining `translate(x, y)`, `skew(skewX, skewY)`, and `rotate(wheelSpinRotation)`.

4. **Calibration UI (Debug Panel)**
   - Build a floating panel that you can open to manually scrub the `driftAngle` back and forth.
   - Provide range sliders to adjust the `X`, `Y`, `Size`, and `Skew` for the front and rear wheels at whatever angle you're currently viewing.
   - Add a "Copy JSON" button so that once you align all the wheels perfectly, you can copy the data and I can hardcode it into the final script.

## Verification Plan
- [ ] Ensure the wheels rotate smoothly and scale correctly.
- [ ] Verify the debug panel successfully manipulates the wheels in real-time.
- [ ] Ensure the interpolation engine smoothly glides the wheels between calibrated points during the high-speed drift.
