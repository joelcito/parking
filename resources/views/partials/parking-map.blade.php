    <div class="card-body">
        <div class="floor-tabs">
            <button class="floor-tab active" data-floor="1">Piso 1<small>20/24</small>
            </button>
            <button class="floor-tab " data-floor="2">Piso 2<small>22/24</small>
            </button>
            <button class="floor-tab " data-floor="3">Piso 3<small>21/24</small>
            </button>
        </div>
        <div class="map-summary">
            <span>Distribución de espacios</span>
            <strong>20 lugares disponibles</strong>
        </div>
        <div class="parking-map">
            <div class="parking-row">
                <button class="space  " data-space="1"  aria-label="Lugar 1, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>01</span>
                </button>
                <button class="space  " data-space="2"  aria-label="Lugar 2, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>02</span>
                </button>
                <button class="space occupied " data-space="3" disabled aria-label="Lugar 3, ocupado">@include('partials.icon', ['name' => 'car'])
                    <span>03</span>
                </button>
                <button class="space occupied " data-space="4" disabled aria-label="Lugar 4, ocupado">@include('partials.icon', ['name' => 'car'])
                    <span>04</span>
                </button>
                <button class="space  " data-space="5"  aria-label="Lugar 5, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>05</span>
                </button>
                <button class="space reserved " data-space="6" disabled aria-label="Lugar 6, reservado">@include('partials.icon', ['name' => 'shield'])
                    <span>06</span>
                </button>
                <button class="space  " data-space="7"  aria-label="Lugar 7, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>07</span>
                </button>
                <button class="space  " data-space="8"  aria-label="Lugar 8, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>08</span>
                </button>
                <button class="space  " data-space="9"  aria-label="Lugar 9, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>09</span>
                </button>
                <button class="space occupied " data-space="10" disabled aria-label="Lugar 10, ocupado">@include('partials.icon', ['name' => 'car'])
                    <span>10</span>
                </button>
                <button class="space  " data-space="11"  aria-label="Lugar 11, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>11</span>
                </button>
                <button class="space  " data-space="12"  aria-label="Lugar 12, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>12</span>
                </button>
            </div>
            <div class="driveway">ENTRADA &nbsp; · · · · · &nbsp; CIRCULACIÓN &nbsp; · · · · · &nbsp; SALIDA</div>
            <div class="parking-row">
                <button class="space  " data-space="13"  aria-label="Lugar 13, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>13</span>
                </button>
                <button class="space  " data-space="14"  aria-label="Lugar 14, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>14</span>
                </button>
                <button class="space  " data-space="15"  aria-label="Lugar 15, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>15</span>
                </button>
                <button class="space  " data-space="16"  aria-label="Lugar 16, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>16</span>
                </button>
                <button class="space  " data-space="17"  aria-label="Lugar 17, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>17</span>
                </button>
                <button class="space  " data-space="18"  aria-label="Lugar 18, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>18</span>
                </button>
                <button class="space  " data-space="19"  aria-label="Lugar 19, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>19</span>
                </button>
                <button class="space  " data-space="20"  aria-label="Lugar 20, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>20</span>
                </button>
                <button class="space  " data-space="21"  aria-label="Lugar 21, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>21</span>
                </button>
                <button class="space  " data-space="22"  aria-label="Lugar 22, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>22</span>
                </button>
                <button class="space  " data-space="23"  aria-label="Lugar 23, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>23</span>
                </button>
                <button class="space  " data-space="24"  aria-label="Lugar 24, disponible">@include('partials.icon', ['name' => 'car'])
                    <span>24</span>
                </button>
            </div>
        </div>
        <div class="map-legend">
            <span>
                <i class="legend-swatch">
            </i>Disponible</span>
            <span>
                <i class="legend-swatch occupied">
            </i>Ocupado</span>
            <span>
                <i class="legend-swatch reserved">
            </i>Reservado</span>
        </div>
    </div>
