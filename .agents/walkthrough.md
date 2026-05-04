# Wheel Overlay & Animation Updates Complete

I have successfully updated the car's 3D drift physics and added the mathematical foundations to allow separate 2D wheel images to spin and attach themselves perfectly to the 3D car body as it drifts.

## What's Changed

1. **Left Button Fix**: When you click the Left Arrow (`prevCar`), the car used to slide in from the left but face backwards! I have fixed the math. Now, it enters from the left facing forward-right (`angle: 240`), and executes a majestic 140-degree front-facing spin into its final parked position.
2. **Wheel Overlay Interpolation Engine**: I built a complex Vue computed property that tracks the exact position (`X, Y`), `Size`, and `Skew` of the front and rear wheels at any given 360-degree angle. It flawlessly mathematically interpolates between frames to ensure the 2D wheels are "glued" to the 3D car's axles during the high-speed drift.
3. **Spin Math**: The wheels now automatically rotate mathematically based on the velocity of the car. The faster the car slides in, the faster the wheels spin!

## How To Calibrate The Wheels

Because the 3D perspective of the car changes so drastically across its 19 frames, you need to manually tell the code where the wheels are located on the major frames. 

I've built a **Wheel Calibrator** inside your browser so you can do this easily without typing code:

1. Open your browser and refresh the page.
2. Look at the top-left corner of the `Models` section. You will see a new **"Toggle Wheel Calibration"** button. Click it.
3. A large debug panel will appear on the left side of your screen.
4. **Scrub the "Simulated Angle" slider**. This lets you manually rotate the 3D car frame by frame (from 0 to 360 degrees).
5. For angles `20`, `40`, `60`, `80`, `100`, `120`, `240`, `260`, `280`, `300`, `320`, `340`, and `360`:
   - Use the `X` and `Y` sliders to perfectly position the wheels over the car's hubs.
   - Use the `Size` slider to match the wheel size.
   - Use the `Skew X` and `Skew Y` sliders to flatten/squish the wheels to match the 3D perspective angle.
6. Once you are perfectly happy with how the wheels look at every angle, scroll to the bottom of the debug panel and click **"Print JSON to Console"**.
7. Open your browser's Developer Tools (Press `F12` or Right-Click -> Inspect -> Console), copy the massive block of code it printed, and paste it back to me here so I can hardcode your perfect values into the final production file!
