import fs from 'node:fs';
import zlib from 'node:zlib';

const catalogPath = 'config/costos_directos_insumos_base.json';
const formPath = 'views/proyectos/form.php';
const fechaPrecioHoy = new Intl.DateTimeFormat('en-CA', {
  timeZone: 'America/Bogota',
  year: 'numeric',
  month: '2-digit',
  day: '2-digit',
}).format(new Date());

const normalize = (value) => String(value ?? '')
  .normalize('NFD')
  .replace(/[\u0300-\u036f]/g, '')
  .toLowerCase()
  .replace(/\s+/g, ' ')
  .trim();

const hasAny = (text, terms) => terms.some((term) => text.includes(term));

const headerCodes = new Set([
  100, 101, 120, 180, 200, 240, 280, 310, 350, 370, 400, 500, 600,
  700, 701, 725, 746, 760, 772, 800, 805, 850, 900, 960, 1000, 1011,
  1022, 1040, 1053, 1070, 1093, 1100, 1120, 1130, 1150, 1170, 1300,
  1301, 1700, 1900, 3000, 3500, 3600, 3700, 3800, 3900,
]);

const looksLikeHeaderText = (value) => {
  const text = String(value ?? '').trim();
  if (text === '') return false;
  const letters = text.replace(/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ]/g, '');
  if (letters.length < 4) return false;
  const upper = letters.replace(/[áéíóúüñ]/g, (c) => ({ á: 'A', é: 'E', í: 'I', ó: 'O', ú: 'U', ü: 'U', ñ: 'N' }[c] || c)).toUpperCase();
  return letters === upper;
};

const isHeaderRow = (row) => {
  const code = Number(row.codigo) || 0;
  const unidad = normalize(row.unidad);
  const precio = Number(row.precio_unitario ?? row.precio ?? 0) || 0;
  const cantidad = Number(row.cantidad ?? 0) || 0;
  const active = !(row.activo === false || row.activo === 0 || row.activo === '0');
  return !active
    && unidad === ''
    && precio <= 0
    && cantidad <= 0
    && (headerCodes.has(code) || looksLikeHeaderText(row.descripcion));
};

const classifySubfamilia = (row) => {
  const d = normalize(row.descripcion);
  const code = Number(row.codigo) || 0;

  if (isHeaderRow(row)) return '00. Encabezados del catalogo';

  if (hasAny(d, ['sika', 'sikafill', 'cypex', 'xypex', 'manto', 'tela asfaltica', 'emulsion asfaltica', 'asflatica', 'impermeabil', 'sellalon', 'sellante', 'silicona', 'curador de membrana', 'aditivo', 'acronal', 'separol'])) {
    return 'Impermeabilizantes, aditivos y sellantes';
  }
  if (hasAny(d, ['arena', 'china', 'triturado', 'zahorra', 'afirmado', 'recebo', 'relleno', 'petreo', 'cantera', 'grava', 'coralina retasos', 'arena silice'])) {
    return 'Agregados, cantera y rellenos';
  }
  if (hasAny(d, ['cemento', 'cal ', 'cal nare', 'mortero', 'concreto pre', 'concreto prem', 'bomba de concreto', 'bloquelon', 'ladrillo', 'bloque', 'calado'])) {
    return 'Cementos, morteros, concretos y mamposteria';
  }
  if (hasAny(d, ['varilla', 'malla electrosoldada', 'acero', 'perfil', 'angulo', 'platina', 'tubo metalico', 'tubo galvanizado', 'estructura metalica', 'metaldeck', 'lamina de zinc', 'lamina galvanizada', 'alambre', 'puntilla', 'perno', 'tuerca', 'arandela', 'soldadura', 'esparrago', 'reja', 'baranda metalica', 'cerramiento', 'malla eslabonada'])) {
    return 'Aceros, perfiles, laminas y fijaciones';
  }
  if (hasAny(d, ['fibrocemento', 'eternit', 'techoline', 'teja', 'cubierta', 'caballete', 'limahoya', 'cumbrera', 'termoacustica'])) {
    return 'Cubiertas y fibrocemento';
  }
  if (hasAny(d, ['madera', 'cativo', 'pino', 'cedro', 'triplex', 'tablex', 'formaleta', 'liston', 'tablon', 'tabla ', 'rh ', 'melamina', 'roble', 'teka', 'carpinteria madera', 'puerta de madera', 'armario', 'mueble'])) {
    return 'Maderas, formaletas y carpinteria';
  }
  if (hasAny(d, ['porcelanato', 'piso ', 'enchape', 'granito', 'marmol', 'boquilla', 'pegacore', 'pegante para piedra', 'cruceta', 'guarda escoba', 'piedra para fachada', 'fachada', 'pirlan', 'brillada', 'quemada de pisos', 'caucho'])) {
    return 'Pisos, enchapes y revestimientos';
  }
  if (hasAny(d, ['pintura', 'estuco', 'vinilo', 'esmalte', 'anticorros', 'epoxica', 'graniplast', 'temple', 'thiner', 'disolvente', 'removedor de oxido', 'lija', 'brocha', 'rodillo'])) {
    return 'Pinturas, estucos y recubrimientos';
  }
  if (hasAny(d, ['drywall', 'yeso', 'superboard', 'canal b', 'paral b', 'omega', 'vigueta', 'dilatacion z', 'cinta malla', 'cinta de papel', 'masilla', 'fulminante', 'tornillo lamina', 'tornillo estructura', 'cielo raso'])) {
    return 'Drywall, cielorrasos y placas livianas';
  }
  if (hasAny(d, ['estufa', 'horno', 'campana electrica', 'electrodomestico', 'calentador de agua', 'gas ', 'red gas', 'palp'])) {
    return 'Gas, cocina y electrodomesticos';
  }
  if (hasAny(d, ['tuberia suministro', 'hidraulico', 'pvc 1', 'pvc 2', 'pvc 3', 'pvc 4', 'pvc 6', 'union de', 'adaptador macho', 'adaptador hembra', 'tee de', 'teflon', 'tanque plastico', 'cheque', 'llave de', 'valvula', 'cpvc'])) {
    return 'Red hidraulica: tuberias, valvulas y accesorios';
  }
  if (hasAny(d, ['sanitaria pvc', 'tuberia sanitaria', 'codo 45', 'codo 90', 'cxc sanitario', 'cxe', 'yee sanitaria', 'tee sanitaria', 'rejilla de piso', 'aguas lluvias', 'ventilacion', 'limpiador de pvc', 'pegante pvc'])) {
    return 'Red sanitaria y aguas lluvias';
  }
  if (hasAny(d, ['sanitario', 'lavaman', 'lavaplatos', 'griferia', 'ducha', 'teleducha', 'orinal', 'lavadero', 'sifon', 'manguera', 'incrustaciones', 'jacuzzi', 'tapa registro', 'aparato hidro'])) {
    return 'Aparatos sanitarios, griferias y accesorios';
  }
  if (code >= 700 && code < 900) return 'Red hidrosanitaria general';

  if (hasAny(d, ['cable', 'alambre de cobre', 'thhn', 'coaxial', 'telefonico', 'sonido', 'datos'])) {
    return 'Cableado electrico, voz y datos';
  }
  if (hasAny(d, ['tuberia conduit', 'conduit', 'emt', 'curva', 'capacete', 'caja ', 'adaptador terminal', 'terminales emt', 'suplemento', 'tapa ciega'])) {
    return 'Canalizaciones electricas y EMT';
  }
  if (hasAny(d, ['interruptor', 'toma ', 'tablero', 'breaker', 'lampara', 'bombillo', 'roseta', 'control de acceso', 'ups', 'digi turno', 'tv plana', 'soporte de muro de tv'])) {
    return 'Aparatos electricos, iluminacion y tableros';
  }
  if (code >= 900 && code < 1200) return 'Redes electricas, voz y datos';

  if (hasAny(d, ['aire acondicionado', 'mini split', 'btu', 'refrigeracion', 'cuarto frio', 'tuberia de cobre', 'aa ', 'ducteria aa', 'hurubatex'])) {
    return 'Climatizacion y refrigeracion';
  }

  if (hasAny(d, ['oficial', 'ayudante', 'cuadrilla', 'paletero', 'topografo', 'cadenero', 'soldador', 'vidriero', 'plomeria', 'electricidad', 'm.o.'])) {
    return 'Mano de obra y cuadrillas';
  }
  if (hasAny(d, ['volqueta', 'andamio', 'vibro', 'trompo', 'retroexcavadora', 'malacate', 'vibrador', 'herramientas menores', 'compresor', 'carro tanque', 'motoniveladora', 'mini cargador', 'senal temporal', 'regla vibratoria', 'aspersor', 'cepillo', 'llana', 'soplete', 'generador', 'escalera', 'pulidora', 'cortadora', 'allanadora', 'taladro', 'diferencial', 'hidrolavadora', 'maquina de soldadura', 'camabaja'])) {
    return 'Equipos, herramientas y maquinaria';
  }

  if (hasAny(d, ['ventaneria', 'vidrio templado', 'aluminio', 'bisagra', 'manija', 'chapeta', 'socalo en aluminio', 'perfil f', 'perfil en u'])) {
    return 'Aluminio, vidrio y ventaneria';
  }
  if (hasAny(d, ['aula temporal', 'bateria sanitaria temporal', 'mekano', 'inmocente', 'campamento', 'transporte', 'cargue', 'descargue', 'dispocision', 'disposicion', 'escombros'])) {
    return 'Temporales, transporte y logistica';
  }
  if (hasAny(d, ['jardineria', 'planta', 'grama', 'jardinera', 'paisajismo'])) {
    return 'Paisajismo y exteriores';
  }
  if (hasAny(d, ['diseno ', 'diseño', 'estudio de suelos'])) {
    return 'Disenos y estudios tecnicos';
  }
  if (hasAny(d, ['silla', 'banca', 'caneca', 'cancha', 'marco multiple', 'balancin', 'columpio', 'carrusel', 'bicicleta', 'modulo calentador', 'mobiliario', 'archivador', 'escritorio', 'mesa'])) {
    return 'Mobiliario y dotacion';
  }
  if (hasAny(d, ['piscina', 'rompeolas'])) {
    return 'Piscinas y zonas humedas';
  }

  if (code >= 600 && code < 700) return 'Subcontratos y suministros especializados';
  if (code >= 1200 && code < 1400) return 'Climatizacion y refrigeracion';
  if (code >= 1700 && code < 1900) return 'Subcontratos y suministros especializados';
  if (code >= 1900 && code < 2000) return 'Disenos, paisajismo y estudios';
  if (code >= 3000 && code < 4000) return 'Dotacion, mobiliario y acabados especiales';

  return 'Insumos generales por clasificar';
};

const data = JSON.parse(fs.readFileSync(catalogPath, 'utf8'));
const rows = Array.isArray(data.insumos) ? data.insumos : [];
const rebuilt = rows.map((row) => {
  const unidadRaw = String(row.unidad ?? '').trim();
  const unidadParecePrecio = /^\d+([.,]\d+)?$/.test(unidadRaw) && (Number(row.precio_unitario ?? row.precio ?? 0) || 0) <= 0;
  const precioCorregido = unidadParecePrecio ? Number(unidadRaw.replace(',', '.')) : Number(row.precio_unitario ?? row.precio ?? 0) || 0;
  const familiaExcel = String(row.familia_excel || row.familia || '').trim();
  const rowCorregido = {
    ...row,
    unidad: unidadParecePrecio ? 'un' : unidadRaw,
    precio_unitario: precioCorregido,
    valor_referencia: Number(row.valor_referencia ?? 0) > 0 ? Number(row.valor_referencia ?? 0) : precioCorregido,
    fecha_precio: String(row.fecha_precio || fechaPrecioHoy).trim(),
  };
  const subfamilia = classifySubfamilia(rowCorregido);
  return {
    ...rowCorregido,
    familia: 'insumos',
    familia_excel: familiaExcel,
    subfamilia,
    observacion: isHeaderRow(row)
      ? 'Encabezado de agrupacion tomado del Excel; se conserva inactivo como referencia.'
      : 'Insumo tomado de F5_1 Insumos para futura integracion APU.',
  };
});

data.insumos = rebuilt;
data.familias = ['insumos'];
data.meta = {
  ...(data.meta || {}),
  familia_modelo: 'insumos',
  criterio_agrupacion: 'subfamilia_apu',
  reconstruido_en: new Date().toISOString(),
};

fs.writeFileSync(catalogPath, `${JSON.stringify(data, null, 2)}\n`);

const compactRows = rebuilt.map((row) => ({
  f: row.familia,
  x: row.familia_excel,
  s: row.subfamilia,
  c: row.codigo,
  d: row.descripcion,
  u: row.unidad,
  q: row.cantidad,
  p: row.precio_unitario,
  fp: row.fecha_precio,
  v: row.valor_referencia,
  a: row.activo,
  t: row.tipo_origen,
  h: row.hoja_origen,
  r: row.fila_origen,
  l: row.listo_apu,
}));

const fallback = zlib.gzipSync(Buffer.from(JSON.stringify(compactRows), 'utf8')).toString('base64');
const form = fs.readFileSync(formPath, 'utf8');
const fallbackPattern = /\$costosDirectosInsumosBaseFallbackGzip = '[^']*';/;

if (!fallbackPattern.test(form)) {
  throw new Error('No se encontro el bloque fallback en el formulario.');
}

const nextForm = form.replace(
  fallbackPattern,
  `$costosDirectosInsumosBaseFallbackGzip = '${fallback}';`,
);

if (nextForm !== form) {
  fs.writeFileSync(formPath, nextForm);
}

const summary = rebuilt.reduce((acc, row) => {
  acc[row.subfamilia] = (acc[row.subfamilia] || 0) + 1;
  return acc;
}, {});

console.log(JSON.stringify({
  rows: rebuilt.length,
  active: rebuilt.filter((row) => row.activo).length,
  subfamilias: Object.keys(summary).length,
  fallbackLength: fallback.length,
  fecha_precio: fechaPrecioHoy,
}, null, 2));
