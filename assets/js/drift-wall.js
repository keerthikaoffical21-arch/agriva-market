/**
 * AGRIVA DriftWall - 3D Perspective Wall of Farm Produce & Harvests
 * Recreated in Vanilla JS & CSS3 3D Hardware Accelerated Transforms
 */

(function () {
  'use strict';

  const defaultItems = [
    {
      image: '/assets/images/farm-hero-bg.jpg',
      title: 'Paddy Fields • நெல் வயல்',
      tag: 'Heritage Rice',
      href: '/catalog?category=grains-millets'
    },
    {
      image: '/assets/images/products/mangoes.jpg',
      title: 'Salem Mangoes • மாம்பழம்',
      tag: 'Naturally Ripened',
      href: '/catalog?category=fruits'
    },
    {
      image: '/assets/images/products/tomatoes.jpg',
      title: 'Farm Fresh Tomatoes • தக்காளி',
      tag: 'Same Day Harvest',
      href: '/catalog?category=vegetables'
    },
    {
      image: '/assets/images/products/milk.jpg',
      title: 'A2 Cow Milk & Ghee • பசும்பால்',
      tag: 'Kangayam Cattle',
      href: '/catalog?category=dairy-honey'
    },
    {
      image: '/assets/images/products/honey.jpg',
      title: 'Wild Forest Honey • மலைத்தேன்',
      tag: 'Raw & Unfiltered',
      href: '/catalog?category=dairy-honey'
    },
    {
      image: '/assets/images/products/turmeric.jpg',
      title: 'Golden Turmeric • மஞ்சள்',
      tag: 'Erode Organic',
      href: '/catalog?category=spices-herbs'
    },
    {
      image: '/assets/images/categories/hydroponics.jpg',
      title: 'Exotic Greens • கீரைகள்',
      tag: 'Hydroponic Pure',
      href: '/catalog?category=hydroponics'
    },
    {
      image: '/assets/images/products/ladyfinger.jpg',
      title: 'Tender Ladyfinger • வெண்டை',
      tag: 'Farm Fresh Okra',
      href: '/catalog?category=vegetables'
    },
    {
      image: '/assets/images/products/papaya.jpg',
      title: 'Sweet Red Papaya • பப்பாளி',
      tag: 'Naturally Tree Ripened',
      href: '/catalog?category=fruits'
    },
    {
      image: '/assets/images/categories/spices-herbs.jpg',
      title: 'Cardamom & Pepper • மிளகு',
      tag: 'Western Ghats',
      href: '/catalog?category=spices-herbs'
    },
    {
      image: '/assets/images/farmers/farmer-selvam.jpg',
      title: 'Family Farmer • விவசாயி',
      tag: '100% Verified',
      href: '/catalog'
    },
    {
      image: '/assets/images/products/black-rice.jpg',
      title: 'Ancient Black Rice • கவுனி',
      tag: 'Traditional Heritage',
      href: '/catalog?category=grains-millets'
    }
  ];

  class DriftWallComponent {
    constructor(container, options = {}) {
      this.container = typeof container === 'string' ? document.querySelector(container) : container;
      if (!this.container) return;

      this.options = Object.assign(
        {
          items: defaultItems,
          columns: 5,
          tileWidth: 200,
          tileHeight: 132,
          gap: 18,
          tilt: 16,
          turn: -14,
          perspective: 1200,
          depth: 120,
          speed: 42,
          direction: 'up',
          variance: 0.45,
          parallax: 0.6,
          lift: 64,
          fade: 0.6,
          dim: 0.55,
          overlayColor: '#060010',
          radius: 14,
          roll: 0,
          pauseOnHover: false,
          grayscale: false
        },
        options
      );

      this.init();
    }

    init() {
      const {
        items,
        columns,
        tileWidth,
        tileHeight,
        gap,
        tilt,
        turn,
        perspective,
        depth,
        speed,
        variance,
        radius,
        overlayColor,
        dim,
        fade,
        parallax,
        pauseOnHover
      } = this.options;

      this.container.classList.add('drift-wall-wrapper');
      this.container.style.perspective = `${perspective}px`;

      // Main 3D Stage
      const stage = document.createElement('div');
      stage.className = 'drift-wall-stage';
      const totalWidth = columns * tileWidth + (columns - 1) * gap;
      stage.style.width = `${totalWidth}px`;
      stage.style.left = `calc(50% - ${Math.round(totalWidth / 2)}px)`;
      stage.style.top = '-20%';
      stage.style.gap = `${gap}px`;
      stage.style.transform = `rotateX(${tilt}deg) rotateY(${turn}deg) translateZ(${depth}px)`;

      // Distribute items across columns
      const columnItems = Array.from({ length: columns }, () => []);
      items.forEach((item, idx) => {
        columnItems[idx % columns].push(item);
      });

      // Ensure each column has sufficient items to create an endless loop
      columnItems.forEach((colItems, colIdx) => {
        while (colItems.length < 6) {
          colItems.push(...items.slice(colIdx, colIdx + 4));
        }
      });

      // Build each Column
      columnItems.forEach((colList, colIdx) => {
        const col = document.createElement('div');
        col.className = 'drift-wall-column';
        col.style.width = `${tileWidth}px`;
        col.style.gap = `${gap}px`;

        // Vary speed per column based on variance
        // Center columns drift at base speed, outer columns vary
        const factor = 1 + ((colIdx - (columns - 1) / 2) / ((columns - 1) / 2 || 1)) * variance * (colIdx % 2 === 0 ? 1 : -0.7);
        const colDuration = Math.max(22, Math.round(speed * factor));
        col.style.animationDuration = `${colDuration}s`;
        if (colIdx % 2 === 1) {
          col.style.animationDelay = `-${Math.round(colDuration * 0.4)}s`;
        }

        if (pauseOnHover) {
          col.classList.add('drift-pause-hover');
        }

        // Double the list for infinite seamless loop
        const fullList = [...colList, ...colList];

        fullList.forEach((it) => {
          const tile = document.createElement('a');
          tile.className = 'drift-wall-tile';
          tile.href = it.href || '#';
          tile.style.width = `${tileWidth}px`;
          tile.style.height = `${tileHeight}px`;
          tile.style.borderRadius = `${radius}px`;

          const img = document.createElement('img');
          img.src = it.image;
          img.alt = it.title || 'AGRIVA Harvest';
          img.loading = 'lazy';

          const overlay = document.createElement('div');
          overlay.className = 'drift-tile-overlay';

          const tag = document.createElement('span');
          tag.className = 'drift-tile-tag';
          tag.textContent = it.tag || 'Organic Farm';

          const title = document.createElement('span');
          title.className = 'drift-tile-title';
          title.textContent = it.title || '';

          overlay.appendChild(tag);
          overlay.appendChild(title);
          tile.appendChild(img);
          tile.appendChild(overlay);
          col.appendChild(tile);
        });

        stage.appendChild(col);
      });

      // Shading & Dimming Overlay
      const dimOverlay = document.createElement('div');
      dimOverlay.className = 'drift-wall-overlay';
      dimOverlay.style.backgroundColor = overlayColor;
      dimOverlay.style.opacity = `${dim}`;

      // Gradient Fade Overlay for seamless blend
      const fadeOverlay = document.createElement('div');
      fadeOverlay.className = 'drift-wall-fade-overlay';
      fadeOverlay.style.background = `linear-gradient(to bottom, 
        ${overlayColor} 0%, 
        rgba(6, 0, 16, 0.2) 30%, 
        rgba(6, 0, 16, 0.3) 70%, 
        ${overlayColor} 100%)`;
      fadeOverlay.style.opacity = `${fade}`;

      this.container.appendChild(stage);
      this.container.appendChild(dimOverlay);
      this.container.appendChild(fadeOverlay);

      // Interactive Parallax on mouse move
      if (parallax > 0) {
        let mouseX = 0;
        let mouseY = 0;
        let currentX = 0;
        let currentY = 0;
        let rafId = null;

        const handleMouseMove = (e) => {
          const rect = this.container.getBoundingClientRect();
          const x = (e.clientX - rect.left) / rect.width - 0.5;
          const y = (e.clientY - rect.top) / rect.height - 0.5;
          mouseX = x * 20 * parallax;
          mouseY = y * 20 * parallax;

          if (!rafId) {
            rafId = requestAnimationFrame(updateParallax);
          }
        };

        const updateParallax = () => {
          currentX += (mouseX - currentX) * 0.08;
          currentY += (mouseY - currentY) * 0.08;

          const currentTilt = tilt - currentY;
          const currentTurn = turn + currentX;

          stage.style.transform = `rotateX(${currentTilt.toFixed(2)}deg) rotateY(${currentTurn.toFixed(2)}deg) translateZ(${depth}px)`;

          if (Math.abs(mouseX - currentX) > 0.01 || Math.abs(mouseY - currentY) > 0.01) {
            rafId = requestAnimationFrame(updateParallax);
          } else {
            rafId = null;
          }
        };

        this.container.parentElement.addEventListener('mousemove', handleMouseMove, { passive: true });
      }
    }
  }

  // Export to window for global invocation
  window.DriftWall = DriftWallComponent;

  // Auto-mount if #hero-drift-wall is in DOM
  document.addEventListener('DOMContentLoaded', () => {
    const heroWallEl = document.getElementById('hero-drift-wall');
    if (heroWallEl) {
      new DriftWallComponent(heroWallEl, {
        columns: 5,
        tileWidth: 200,
        tileHeight: 132,
        gap: 18,
        tilt: 16,
        turn: -14,
        perspective: 1200,
        depth: 120,
        speed: 42,
        direction: 'up',
        variance: 0.45,
        parallax: 0.6,
        lift: 64,
        fade: 0.6,
        dim: 0.55,
        overlayColor: '#060010',
        radius: 14,
        roll: 0,
        pauseOnHover: false,
        grayscale: false
      });
    }
  });
})();
