<?php

/**
 * Plantillas de contratos del panel. Solo se edita texto: {campo} se reemplaza por lo escrito en el formulario
 * y, si queda vacío, sale una línea para llenar a mano.
 * Cláusula: [título, texto] o [título, texto, 'campo'] para que solo aparezca si ese campo tiene algo.
 */

$inmueble = ['inmueble_tipo', 'inmueble_direccion', 'inmueble_municipio', 'inmueble_folio'];
$firma = ['firma_ciudad', 'firma_fecha'];
$parte = static fn (string $p): array => [$p . '_nombre', $p . '_documento', $p . '_direccion', $p . '_telefono', $p . '_correo'];

$descInmueble = '{inmueble_tipo} en {inmueble_direccion}, municipio de {inmueble_municipio}, con matrícula inmobiliaria No. {inmueble_folio}';

$cierre = [
    ['Datos personales', 'Las partes autorizan el uso de sus datos personales para cumplir este contrato, según la Ley 1581 de 2012. La política de {empresa_nombre} está en propiedadesjv.com/privacidad.php.'],
    ['Origen de los recursos', 'Las partes declaran que su dinero y sus bienes provienen de actividades lícitas.'],
    ['Avisos', 'Los avisos se envían a las direcciones y correos escritos al inicio. Si alguien cambia sus datos, debe informarlo por escrito.'],
    ['Diferencias', 'Las partes buscarán primero un acuerdo directo, durante 15 días calendario. Si no lo logran, acudirán a un centro de conciliación autorizado y, por último, a los jueces.'],
];

$contratos = [
    'corretaje-venta' => [
        'titulo' => 'Contrato de corretaje para vender un inmueble',
        'servicio' => 'Venta',
        'uso' => 'Un propietario te encarga conseguir comprador.',
        'partes' => ['cliente' => 'EL PROPIETARIO', 'empresa' => 'EL CORREDOR'],
        'campos' => ['Propietario' => $parte('cliente'), 'Inmueble' => $inmueble, 'Condiciones' => ['precio', 'comision', 'exclusividad', 'plazo_meses', 'fecha_inicio'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL PROPIETARIO encarga a EL CORREDOR buscar comprador para el siguiente inmueble: ' . $descInmueble . '.'],
            ['Precio de venta', 'El precio de venta es de {precio}. EL CORREDOR no puede ofrecerlo por un valor menor sin autorización escrita de EL PROPIETARIO.'],
            ['Comisión', 'EL PROPIETARIO pagará a EL CORREDOR una comisión del {comision} % sobre el precio final de venta, más los impuestos que correspondan. La comisión se causa cuando se celebra el negocio con un comprador presentado por EL CORREDOR. Se paga al firmar la escritura pública, salvo que las partes acuerden otra fecha por escrito.'],
            ['Exclusividad', 'Este encargo se entrega {exclusividad}.'],
            ['Duración', 'El contrato dura {plazo_meses} meses desde el {fecha_inicio}. Puede renovarse por acuerdo escrito. Si el inmueble se vende después a una persona presentada por EL CORREDOR durante la vigencia, la comisión también se debe.'],
            ['Obligaciones de EL CORREDOR', 'Promocionar el inmueble, atender a los interesados, coordinar las visitas, informar las ofertas recibidas y acompañar el proceso hasta la firma de la escritura.'],
            ['Obligaciones de EL PROPIETARIO', 'Entregar información verdadera y los documentos del inmueble, permitir las visitas acordadas, informar deudas, embargos, hipotecas o problemas conocidos, y pagar la comisión.'],
            ['Publicidad', 'EL PROPIETARIO autoriza tomar y publicar fotos y videos del inmueble en la web, redes sociales y portales inmobiliarios mientras dure este contrato.'],
            ['Terminación', 'Cualquiera de las partes puede terminar el contrato con aviso escrito de 15 días calendario. Se conserva el derecho a la comisión por los interesados ya presentados.'],
        ],
        'firmas' => ['cliente' => 'EL PROPIETARIO', 'empresa' => 'EL CORREDOR'],
    ],
    'corretaje-compra' => [
        'titulo' => 'Contrato de búsqueda y compra de inmueble',
        'servicio' => 'Compra',
        'uso' => 'Un cliente te encarga buscarle una propiedad para comprar.',
        'partes' => ['cliente' => 'EL CLIENTE', 'empresa' => 'EL ASESOR'],
        'campos' => ['Cliente' => $parte('cliente'), 'Lo que busca' => ['busca_descripcion', 'busca_zona', 'presupuesto'], 'Condiciones' => ['honorarios', 'honorarios_pago', 'plazo_meses', 'fecha_inicio'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL CLIENTE encarga a EL ASESOR buscar un inmueble con estas características: {busca_descripcion}. Zona de interés: {busca_zona}. Presupuesto máximo: {presupuesto}.'],
            ['Servicios incluidos', 'Selección de opciones, organización de visitas, revisión inicial de los documentos disponibles, apoyo en la negociación y acompañamiento hasta la escritura.'],
            ['Honorarios', 'EL CLIENTE pagará {honorarios}. Forma de pago: {honorarios_pago}.'],
            ['Transparencia', 'Si EL ASESOR también recibe comisión del vendedor del inmueble elegido, debe informarlo a EL CLIENTE por escrito antes de cerrar el negocio.'],
            ['Decisión final', 'EL CLIENTE decide libremente si compra. EL ASESOR no garantiza que un banco apruebe el crédito ni que el inmueble aumente de valor.'],
            ['Estudio jurídico', 'La revisión inicial no reemplaza un estudio de títulos hecho por un abogado. EL ASESOR recomienda hacerlo antes de entregar dinero.'],
            ['Duración', 'El contrato dura {plazo_meses} meses desde el {fecha_inicio}. Cualquiera de las partes puede terminarlo con aviso escrito de 15 días calendario.'],
        ],
        'firmas' => ['cliente' => 'EL CLIENTE', 'empresa' => 'EL ASESOR'],
    ],
    'promesa-compraventa' => [
        'titulo' => 'Promesa de compraventa de inmueble',
        'servicio' => 'Compra y venta',
        'uso' => 'Comprador y vendedor ya acordaron el negocio y falta la escritura.',
        'aviso' => 'Llena siempre los linderos, la fecha, la hora y la notaría: sin ellos la promesa puede quedar sin valor. Pide a un abogado que la revise antes de firmar.',
        'partes' => ['vendedor' => 'EL VENDEDOR', 'comprador' => 'EL COMPRADOR'],
        'campos' => ['Vendedor' => $parte('vendedor'), 'Comprador' => $parte('comprador'), 'Inmueble' => [...$inmueble, 'inmueble_linderos', 'inmueble_titulo'], 'Precio y pagos' => ['precio', 'pago_inicial', 'pago_saldo', 'penal_valor'], 'Escritura y entrega' => ['notaria', 'escritura_fecha', 'escritura_hora', 'entrega_fecha'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL VENDEDOR promete vender y EL COMPRADOR promete comprar el siguiente inmueble: ' . $descInmueble . '.'],
            ['Linderos', 'Los linderos del inmueble son: {inmueble_linderos}.'],
            ['Origen de la propiedad', 'EL VENDEDOR adquirió el inmueble mediante {inmueble_titulo}.'],
            ['Precio y forma de pago', 'El precio es de {precio}. Al firmar esta promesa, EL COMPRADOR entrega {pago_inicial}, que hace parte del precio. El saldo se paga así: {pago_saldo}.'],
            ['Escritura pública', 'Las partes firmarán la escritura en la Notaría {notaria}, el {escritura_fecha} a las {escritura_hora}. Solo pueden cambiar la fecha por acuerdo escrito firmado por ambas.'],
            ['Estado del inmueble', 'EL VENDEDOR declara que es el dueño, que el inmueble no ha sido prometido a otra persona y que lo entregará libre de embargos, hipotecas, demandas, arrendamientos y demás limitaciones. Si existe alguna, debe informarla y cancelarla antes de la escritura.'],
            ['Paz y salvos', 'EL VENDEDOR entregará el inmueble al día en impuesto predial, valorización, administración y servicios públicos hasta la fecha de entrega.'],
            ['Entrega', 'EL VENDEDOR entregará el inmueble el {entrega_fecha}, con acta firmada por ambas partes.'],
            ['Gastos', 'Los gastos notariales se pagan por mitades. La retención en la fuente la asume EL VENDEDOR. El impuesto de registro y los derechos de registro los paga EL COMPRADOR.'],
            ['Incumplimiento', 'Quien incumpla pagará a la otra parte {penal_valor} como pena. La parte cumplida puede exigir el cumplimiento o la terminación del negocio, según la ley.'],
        ],
        'firmas' => ['vendedor' => 'EL VENDEDOR', 'comprador' => 'EL COMPRADOR'],
    ],
    'arriendo-vivienda' => [
        'titulo' => 'Contrato de arrendamiento de vivienda urbana',
        'servicio' => 'Arriendo',
        'uso' => 'Para arrendar una casa o apartamento donde vivirá el inquilino.',
        'aviso' => 'En vivienda urbana no se puede pedir depósito en dinero al inquilino. Usa codeudor o póliza de arrendamiento.',
        'partes' => ['arrendador' => 'EL ARRENDADOR', 'arrendatario' => 'EL ARRENDATARIO'],
        'campos' => ['Quién arrienda' => ['arrienda_quien', ...$parte('arrendador')], 'Inquilino' => $parte('arrendatario'), 'Codeudor (opcional)' => $parte('codeudor'), 'Inmueble' => [...$inmueble, 'inmueble_incluye', 'habitantes'], 'Condiciones' => ['canon', 'pago_dia', 'pago_medio', 'plazo_meses', 'fecha_inicio', 'administracion_paga', 'servicios_paga', 'penal_canones'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL ARRENDADOR entrega en arriendo a EL ARRENDATARIO el siguiente inmueble, solo para vivienda: ' . $descInmueble . '.'],
            ['Qué incluye', 'El arriendo incluye: {inmueble_incluye}. El inmueble será habitado por: {habitantes}.'],
            ['Canon', 'El canon es de {canon} mensuales. Se paga por anticipado, dentro de los primeros {pago_dia} días de cada mes, mediante {pago_medio}.'],
            ['Aumento del canon', 'Cada 12 meses de contrato con el mismo canon, EL ARRENDADOR puede aumentarlo hasta el 100 % del IPC del año calendario anterior. Debe informar por escrito el valor y la fecha del aumento, y respetar los topes de la Ley 820 de 2003.'],
            ['Duración', 'El contrato dura {plazo_meses} meses desde el {fecha_inicio}. Si las partes cumplen y nadie lo termina a tiempo, se prorroga en las mismas condiciones y por el mismo tiempo.'],
            ['Administración y servicios', 'La cuota de administración la paga {administracion_paga}. Los servicios públicos los paga {servicios_paga}, desde la entrega y hasta la devolución del inmueble.'],
            ['Obligaciones de EL ARRENDADOR', 'Entregar el inmueble en buen estado, con sus servicios funcionando; mantenerlo apto para vivir; hacer las reparaciones que le correspondan por ley, y entregar una copia firmada de este contrato.'],
            ['Obligaciones de EL ARRENDATARIO', 'Pagar a tiempo, cuidar el inmueble, usarlo solo como vivienda, reparar los daños que cause, cumplir el reglamento de la copropiedad y devolver el inmueble como lo recibió, salvo el desgaste normal.'],
            ['Subarriendo y mejoras', 'EL ARRENDATARIO no puede subarrendar, ceder el contrato ni hacer cambios en el inmueble sin autorización escrita de EL ARRENDADOR.'],
            ['Terminación', 'El contrato puede terminar por acuerdo de las partes, por incumplimiento o por decisión de una de ellas. Los avisos previos, las causales y las indemnizaciones serán los que establece la Ley 820 de 2003.'],
            ['Incumplimiento', 'Quien incumpla pagará a la otra parte una pena equivalente a {penal_canones} cánones de arrendamiento vigentes, sin perjuicio de lo que se deba por cánones y servicios.'],
            ['Codeudor', '{codeudor_nombre}, con documento {codeudor_documento}, dirección {codeudor_direccion}, teléfono {codeudor_telefono} y correo {codeudor_correo}, responde solidariamente con EL ARRENDATARIO por las obligaciones de este contrato.', 'codeudor_nombre'],
            ['Inventario', 'El estado del inmueble al entregarlo consta en un acta de entrega e inventario con fotos, que hace parte de este contrato.'],
        ],
        'firmas' => ['arrendador' => 'EL ARRENDADOR', 'arrendatario' => 'EL ARRENDATARIO', 'codeudor' => 'EL CODEUDOR'],
    ],
    'arriendo-comercial' => [
        'titulo' => 'Contrato de arrendamiento de local u oficina',
        'servicio' => 'Arriendo',
        'uso' => 'Para locales, oficinas y bodegas donde funcionará un negocio.',
        'partes' => ['arrendador' => 'EL ARRENDADOR', 'arrendatario' => 'EL ARRENDATARIO'],
        'campos' => ['Quién arrienda' => ['arrienda_quien', ...$parte('arrendador')], 'Inquilino' => $parte('arrendatario'), 'Codeudor (opcional)' => $parte('codeudor'), 'Inmueble' => [...$inmueble, 'actividad'], 'Condiciones' => ['canon', 'pago_dia', 'pago_medio', 'aumento_comercial', 'plazo_meses', 'fecha_inicio', 'administracion_paga', 'servicios_paga', 'penal_canones'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL ARRENDADOR entrega en arriendo a EL ARRENDATARIO el siguiente inmueble: ' . $descInmueble . '.'],
            ['Uso', 'El inmueble se usará únicamente para: {actividad}. EL ARRENDATARIO debe confirmar que el uso del suelo permite la actividad y tramitar sus permisos.'],
            ['Canon', 'El canon es de {canon} mensuales, más IVA si corresponde. Se paga por anticipado, dentro de los primeros {pago_dia} días de cada mes, mediante {pago_medio}.'],
            ['Aumento del canon', 'Cada 12 meses el canon aumentará así: {aumento_comercial}.'],
            ['Duración', 'El contrato dura {plazo_meses} meses desde el {fecha_inicio}.'],
            ['Renovación', 'El derecho de EL ARRENDATARIO a renovar el contrato y los avisos para no renovarlo se rigen por los artículos 518 y siguientes del Código de Comercio.'],
            ['Administración y servicios', 'La cuota de administración la paga {administracion_paga}. Los servicios públicos los paga {servicios_paga}.'],
            ['Reparaciones y mejoras', 'EL ARRENDADOR hace las reparaciones necesarias que le correspondan por ley. EL ARRENDATARIO repara los daños que cause. Las adecuaciones requieren autorización escrita y no se pagan, salvo acuerdo distinto por escrito.'],
            ['Subarriendo y cesión', 'EL ARRENDATARIO necesita autorización escrita de EL ARRENDADOR para subarrendar o ceder el contrato, sin perjuicio de lo que disponga el Código de Comercio.'],
            ['Incumplimiento', 'Quien incumpla pagará a la otra parte una pena equivalente a {penal_canones} cánones vigentes. La falta de pago permite a EL ARRENDADOR pedir la terminación y la devolución del inmueble.'],
            ['Codeudor', '{codeudor_nombre}, con documento {codeudor_documento}, dirección {codeudor_direccion}, teléfono {codeudor_telefono} y correo {codeudor_correo}, responde solidariamente con EL ARRENDATARIO por las obligaciones de este contrato.', 'codeudor_nombre'],
            ['Inventario', 'El estado del inmueble al entregarlo consta en un acta de entrega e inventario con fotos, que hace parte de este contrato.'],
        ],
        'firmas' => ['arrendador' => 'EL ARRENDADOR', 'arrendatario' => 'EL ARRENDATARIO', 'codeudor' => 'EL CODEUDOR'],
    ],
    'administracion' => [
        'titulo' => 'Contrato de administración de inmueble',
        'servicio' => 'Administración',
        'uso' => 'Un propietario te entrega su inmueble para que lo arriendes y manejes.',
        'aviso' => 'Para administrar arriendos de vivienda de terceros confirma con la Alcaldía si necesitas la matrícula de arrendador.',
        'partes' => ['cliente' => 'EL PROPIETARIO', 'empresa' => 'EL ADMINISTRADOR'],
        'campos' => ['Propietario' => $parte('cliente'), 'Inmueble' => $inmueble, 'Condiciones' => ['canon', 'comision', 'giro_dia', 'giro_cuenta', 'reparacion_tope', 'plazo_meses', 'fecha_inicio'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL PROPIETARIO entrega a EL ADMINISTRADOR, para su administración y arriendo, el siguiente inmueble: ' . $descInmueble . '.'],
            ['Facultades', 'EL ADMINISTRADOR puede promocionar el inmueble, estudiar a los interesados, firmar el contrato de arrendamiento, recibir los cánones, hacer inventarios y dar los avisos necesarios. No puede vender ni hipotecar el inmueble.'],
            ['Canon esperado', 'El inmueble se ofrecerá por un canon mensual de {canon}. Un valor menor requiere autorización escrita de EL PROPIETARIO.'],
            ['Comisión', 'EL ADMINISTRADOR cobrará el {comision} % del canon mensual recaudado, más los impuestos que correspondan, y lo descontará de cada pago.'],
            ['Entrega del dinero', 'EL ADMINISTRADOR girará el saldo a EL PROPIETARIO a más tardar el día {giro_dia} de cada mes, después de recibir el pago del inquilino, a la cuenta: {giro_cuenta}. Con cada giro entregará un resumen de ingresos y descuentos.'],
            ['Falta de pago', 'EL ADMINISTRADOR hará el cobro directo, pero no garantiza con su dinero los cánones que el inquilino no pague, salvo que exista una póliza o un acuerdo escrito.'],
            ['Reparaciones', 'EL ADMINISTRADOR puede ordenar reparaciones necesarias de hasta {reparacion_tope}, con factura o soporte. Los valores mayores requieren aprobación de EL PROPIETARIO, salvo urgencias que pongan en riesgo a las personas o al inmueble.'],
            ['Obligaciones de EL PROPIETARIO', 'Entregar el inmueble en buen estado y con documentos al día, pagar el impuesto predial y las cuotas que le correspondan, y respetar el contrato firmado con el inquilino.'],
            ['Duración', 'El contrato dura {plazo_meses} meses desde el {fecha_inicio} y se renueva por periodos iguales si nadie avisa lo contrario por escrito con 30 días calendario de anticipación.'],
            ['Entrega final', 'Al terminar, EL ADMINISTRADOR entregará los documentos, las llaves, las cuentas finales y los datos del inquilino. El contrato de arrendamiento vigente continúa hasta su terminación legal.'],
        ],
        'firmas' => ['cliente' => 'EL PROPIETARIO', 'empresa' => 'EL ADMINISTRADOR'],
    ],
    'asesoria' => [
        'titulo' => 'Contrato de asesoría inmobiliaria',
        'servicio' => 'Asesoría',
        'uso' => 'Para revisar un negocio, un precio o unos documentos antes de firmar.',
        'partes' => ['cliente' => 'EL CLIENTE', 'empresa' => 'EL ASESOR'],
        'campos' => ['Cliente' => $parte('cliente'), 'Servicio' => ['servicio_descripcion', 'servicio_entrega', 'servicio_fecha'], 'Condiciones' => ['honorarios', 'honorarios_pago'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL ASESOR prestará a EL CLIENTE el siguiente servicio: {servicio_descripcion}.'],
            ['Resultado y fecha', 'EL ASESOR entregará: {servicio_entrega}. Fecha de entrega: {servicio_fecha}, siempre que reciba a tiempo la información necesaria.'],
            ['Honorarios', 'EL CLIENTE pagará {honorarios}. Forma de pago: {honorarios_pago}.'],
            ['Obligaciones de EL CLIENTE', 'Entregar información completa y verdadera, responder las consultas y pagar en las fechas acordadas.'],
            ['Alcance', 'La asesoría se basa en la información disponible y es una recomendación. No reemplaza el concepto de un abogado, un contador o un avaluador inscrito cuando la ley lo exija.'],
            ['Confidencialidad', 'EL ASESOR guardará reserva de los documentos y datos recibidos, y los usará solo para este servicio.'],
            ['Terminación', 'Cualquiera de las partes puede terminar el contrato por escrito. EL CLIENTE pagará el trabajo ya realizado.'],
        ],
        'firmas' => ['cliente' => 'EL CLIENTE', 'empresa' => 'EL ASESOR'],
    ],
    'avaluo' => [
        'titulo' => 'Contrato para avalúo de inmueble',
        'servicio' => 'Avalúos',
        'uso' => 'Un cliente necesita saber el valor de su inmueble.',
        'aviso' => 'Un avalúo formal solo lo puede firmar un avaluador inscrito en el Registro Abierto de Avaluadores (RAA). Escribe sus datos antes de usar este contrato.',
        'partes' => ['cliente' => 'EL CLIENTE', 'empresa' => 'EL CONTRATISTA'],
        'campos' => ['Cliente' => $parte('cliente'), 'Inmueble' => $inmueble, 'Avalúo' => ['avaluo_fin', 'avaluador_nombre', 'avaluador_raa', 'servicio_fecha'], 'Condiciones' => ['honorarios', 'honorarios_pago'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL CONTRATISTA coordinará el avalúo del siguiente inmueble: ' . $descInmueble . '. El avalúo se usará para: {avaluo_fin}.'],
            ['Avaluador', 'El avalúo lo hará y firmará {avaluador_nombre}, avaluador inscrito en el Registro Abierto de Avaluadores (RAA) con el No. {avaluador_raa}, conforme a la Ley 1673 de 2013.'],
            ['Entrega', 'El informe escrito se entregará el {servicio_fecha}, después de la visita al inmueble y de recibir los documentos.'],
            ['Honorarios', 'EL CLIENTE pagará {honorarios}. Forma de pago: {honorarios_pago}. El pago no depende del valor que resulte.'],
            ['Obligaciones de EL CLIENTE', 'Permitir la visita y entregar el certificado de tradición, la escritura, el impuesto predial y los demás documentos necesarios.'],
            ['Independencia', 'El avaluador actúa con independencia. EL CLIENTE no puede pedir que se cambie el valor, pero sí que se corrijan errores comprobables.'],
        ],
        'firmas' => ['cliente' => 'EL CLIENTE', 'empresa' => 'EL CONTRATISTA'],
    ],
    'inversion' => [
        'titulo' => 'Contrato de asesoría en inversión inmobiliaria',
        'servicio' => 'Inversión',
        'uso' => 'Un cliente quiere que le busques y analices oportunidades para invertir.',
        'aviso' => 'No recibas dinero de los clientes para invertirlo por ellos: captar recursos del público sin autorización es un delito.',
        'partes' => ['cliente' => 'EL INVERSIONISTA', 'empresa' => 'EL ASESOR'],
        'campos' => ['Inversionista' => $parte('cliente'), 'Inversión' => ['busca_descripcion', 'busca_zona', 'presupuesto'], 'Condiciones' => ['honorarios', 'honorarios_pago', 'plazo_meses', 'fecha_inicio'], 'Firma' => $firma],
        'clausulas' => [
            ['Objeto', 'EL ASESOR buscará y analizará oportunidades de inversión inmobiliaria para EL INVERSIONISTA. Interés: {busca_descripcion}. Zona: {busca_zona}. Presupuesto: {presupuesto}.'],
            ['Servicios incluidos', 'Búsqueda de opciones, comparación de precios de la zona, estimación de ingresos y gastos, visitas y apoyo en la negociación.'],
            ['Honorarios', 'EL INVERSIONISTA pagará {honorarios}. Forma de pago: {honorarios_pago}.'],
            ['Sin garantía de rentabilidad', 'Las cifras son estimaciones. EL ASESOR no promete ganancias, valorización ni plazos de venta. EL INVERSIONISTA conoce los riesgos y toma la decisión final.'],
            ['Manejo del dinero', 'EL ASESOR no recibe ni administra el dinero de la inversión. EL INVERSIONISTA lo paga directamente al vendedor o a la entidad correspondiente.'],
            ['Conflicto de interés', 'EL ASESOR informará por escrito si tiene interés o recibe comisión de otra parte en alguna oportunidad presentada.'],
            ['Duración', 'El contrato dura {plazo_meses} meses desde el {fecha_inicio}. Cualquiera de las partes puede terminarlo con aviso escrito de 15 días calendario.'],
        ],
        'firmas' => ['cliente' => 'EL INVERSIONISTA', 'empresa' => 'EL ASESOR'],
    ],
    'acta-entrega' => [
        'titulo' => 'Acta de entrega e inventario del inmueble',
        'servicio' => 'Arriendo, venta y administración',
        'uso' => 'Para dejar constancia del estado del inmueble al entregarlo o recibirlo.',
        'partes' => ['cliente' => 'QUIEN ENTREGA', 'comprador' => 'QUIEN RECIBE'],
        'campos' => ['Quien entrega' => $parte('cliente'), 'Quien recibe' => $parte('comprador'), 'Inmueble' => $inmueble, 'Estado' => ['entrega_motivo', 'inventario', 'medidores', 'llaves', 'observaciones'], 'Firma' => $firma],
        'sin_cierre' => true,
        'clausulas' => [
            ['Entrega', 'QUIEN ENTREGA pone a disposición de QUIEN RECIBE el siguiente inmueble: ' . $descInmueble . '. Motivo de la entrega: {entrega_motivo}.'],
            ['Estado por espacios', '{inventario}'],
            ['Lectura de medidores', '{medidores}'],
            ['Llaves y controles', '{llaves}'],
            ['Observaciones', '{observaciones}'],
            ['Constancia', 'Las partes revisaron juntas el inmueble y están de acuerdo con lo escrito. Las fotos y videos tomados el día de la entrega hacen parte de esta acta.'],
        ],
        'firmas' => ['cliente' => 'QUIEN ENTREGA', 'comprador' => 'QUIEN RECIBE'],
    ],
];

foreach ($contratos as &$c) {
    if (empty($c['sin_cierre'])) {
        $c['clausulas'] = [...$c['clausulas'], ...$cierre];
    }
}
unset($c);

// Campo => [etiqueta, tipo, ejemplo u opciones]. Tipos: texto, largo, dinero, numero, fecha, lista.
$campos = [
    'inmueble_tipo' => ['Tipo de inmueble', 'texto', 'Ej.: apartamento'],
    'inmueble_direccion' => ['Dirección', 'texto', 'Con torre, apartamento o interior'],
    'inmueble_municipio' => ['Municipio', 'texto', 'Ej.: Medellín'],
    'inmueble_folio' => ['Matrícula inmobiliaria', 'texto', 'Está en el certificado de tradición'],
    'inmueble_linderos' => ['Linderos', 'largo', 'Cópialos de la escritura'],
    'inmueble_titulo' => ['Cómo lo adquirió el vendedor', 'texto', 'Ej.: escritura pública No. 123 de la Notaría 5 de Medellín'],
    'inmueble_incluye' => ['Qué incluye', 'texto', 'Ej.: parqueadero 12, cuarto útil 4'],
    'habitantes' => ['Quiénes vivirán allí', 'texto', 'Ej.: 2 adultos y 1 niño'],
    'actividad' => ['Actividad del negocio', 'texto', 'Ej.: venta de ropa'],
    'precio' => ['Precio de venta', 'dinero', ''],
    'pago_inicial' => ['Pago al firmar', 'dinero', ''],
    'pago_saldo' => ['Cómo se paga el saldo', 'largo', 'Valores, fechas y forma de pago'],
    'penal_valor' => ['Pena por incumplir', 'dinero', ''],
    'penal_canones' => ['Pena por incumplir (número de cánones)', 'numero', ''],
    'notaria' => ['Notaría', 'texto', 'Ej.: 5 de Medellín'],
    'escritura_fecha' => ['Fecha de la escritura', 'fecha', ''],
    'escritura_hora' => ['Hora de la escritura', 'texto', 'Ej.: 10:00 a.m.'],
    'entrega_fecha' => ['Fecha de entrega del inmueble', 'fecha', ''],
    'comision' => ['Comisión (%)', 'numero', ''],
    'exclusividad' => ['Exclusividad', 'lista', ['en exclusiva: solo EL CORREDOR puede ofrecer el inmueble' => 'Sí, en exclusiva', 'sin exclusividad: EL PROPIETARIO puede venderlo por su cuenta o con otros corredores' => 'No, sin exclusividad']],
    'plazo_meses' => ['Duración (meses)', 'numero', ''],
    'fecha_inicio' => ['Fecha de inicio', 'fecha', ''],
    'busca_descripcion' => ['Qué busca', 'largo', 'Tipo, habitaciones, área, parqueadero'],
    'busca_zona' => ['Zona', 'texto', 'Ej.: Laureles o Belén'],
    'presupuesto' => ['Presupuesto', 'dinero', ''],
    'honorarios' => ['Honorarios', 'texto', 'Ej.: $500.000 o 3 % del precio de compra'],
    'honorarios_pago' => ['Forma de pago', 'texto', 'Ej.: 50 % al firmar y 50 % al entregar'],
    'arrienda_quien' => ['Quién firma como arrendador', 'lista', ['propietario' => 'El propietario directamente', 'empresa' => 'La empresa, en nombre del propietario']],
    'canon' => ['Canon mensual', 'dinero', ''],
    'pago_dia' => ['Días para pagar cada mes', 'numero', 'Ej.: 5'],
    'pago_medio' => ['Medio de pago', 'texto', 'Ej.: transferencia, con banco y cuenta'],
    'aumento_comercial' => ['Aumento anual', 'texto', 'Ej.: IPC más 1 punto'],
    'administracion_paga' => ['Administración a cargo de', 'lista', ['EL ARRENDADOR' => 'Arrendador', 'EL ARRENDATARIO' => 'Inquilino']],
    'servicios_paga' => ['Servicios a cargo de', 'lista', ['EL ARRENDATARIO' => 'Inquilino', 'EL ARRENDADOR' => 'Arrendador']],
    'giro_dia' => ['Día del giro al propietario', 'numero', ''],
    'giro_cuenta' => ['Cuenta del propietario', 'texto', 'Banco, tipo y número'],
    'reparacion_tope' => ['Tope de reparaciones sin permiso', 'dinero', ''],
    'servicio_descripcion' => ['Servicio contratado', 'largo', 'Ej.: revisar los documentos y el precio de un apartamento'],
    'servicio_entrega' => ['Qué se entrega', 'texto', 'Ej.: informe escrito'],
    'servicio_fecha' => ['Fecha de entrega', 'fecha', ''],
    'avaluo_fin' => ['Para qué se necesita', 'texto', 'Ej.: venta, crédito, sucesión'],
    'avaluador_nombre' => ['Nombre del avaluador', 'texto', ''],
    'avaluador_raa' => ['Número RAA', 'texto', ''],
    'entrega_motivo' => ['Motivo', 'texto', 'Ej.: inicio del arriendo'],
    'inventario' => ['Inventario por espacios', 'largo', "Sala: pintura en buen estado\nCocina: estufa funcionando"],
    'medidores' => ['Lectura de medidores', 'texto', 'Agua, energía y gas'],
    'llaves' => ['Llaves y controles', 'texto', 'Ej.: 2 llaves y 1 control'],
    'observaciones' => ['Observaciones', 'largo', ''],
    'firma_ciudad' => ['Ciudad', 'texto', 'Ej.: Medellín'],
    'firma_fecha' => ['Fecha de firma', 'fecha', ''],
];
foreach (['cliente', 'vendedor', 'comprador', 'arrendador', 'arrendatario', 'codeudor'] as $p) {
    $campos[$p . '_nombre'] = ['Nombre completo', 'texto', ''];
    $campos[$p . '_documento'] = ['Documento', 'texto', 'Ej.: C.C. 1.234.567'];
    $campos[$p . '_direccion'] = ['Dirección', 'texto', ''];
    $campos[$p . '_telefono'] = ['Teléfono', 'texto', ''];
    $campos[$p . '_correo'] = ['Correo', 'texto', ''];
}

return ['contratos' => $contratos, 'campos' => $campos];
